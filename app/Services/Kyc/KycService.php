<?php

namespace App\Services\Kyc;

use App\Exceptions\DealException;
use App\Models\KycSubmission;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Manual identity check (KYC). The person sends NID front and back, a live selfie, name, birth date and phone.
 * The admin looks at them and approves or rejects with a reason.
 *
 * Privacy rules (docs/04-security-and-legal.md): images are stored ENCRYPTED in private storage (never under public/),
 * only an admin can open them (through KycReviewController), the NID number is never typed into the database or logs,
 * and the images are deleted some days after the decision (safedeal:purge-kyc-images).
 */
class KycService
{
    private const DISK = 'local';

    /**
     * @param  array{full_name: string, birth_date: string, phone: string, nid_number: string}  $data
     * @return KycSubmission
     */
    public function submit(User $user, array $data, UploadedFile $front, UploadedFile $back, UploadedFile $selfie): KycSubmission
    {
        app(\App\Services\Settings\Maintenance::class)->assertOpen('kyc', $user);
        if (in_array($user->kyc_status, ['pending', 'verified'], true)) {
            throw new DealException('kyc_already');
        }

        // One NID, one account: another person who is waiting or verified with the same number blocks this one.
        $hash = $this->nidHash($data['nid_number']);
        if (KycSubmission::where('nid_hash', $hash)->where('user_id', '!=', $user->id)->whereIn('status', ['pending', 'verified'])->exists()) {
            app(\App\Services\Telegram\AdminAlerts::class)->suspicious('nid', $user);
            throw new DealException('nid_used');
        }

        $paths = [];
        try {
            foreach (['front' => $front, 'back' => $back, 'selfie' => $selfie] as $key => $file) {
                $paths[$key] = $this->store($user, $file);
            }

            return DB::transaction(function () use ($user, $data, $paths, $hash) {
                $sub = KycSubmission::create([
                    'user_id' => $user->id, 'status' => 'pending',
                    'nid_number_enc' => Crypt::encryptString($data['nid_number']), 'nid_hash' => $hash,
                    'full_name' => $data['full_name'], 'birth_date' => $data['birth_date'], 'phone' => $data['phone'],
                    'nid_front_path' => $paths['front'], 'nid_back_path' => $paths['back'], 'selfie_path' => $paths['selfie'],
                ]);
                $user->forceFill(['kyc_status' => 'pending'])->save();
                app(\App\Services\Telegram\AdminAlerts::class)->kycSubmitted($user, $sub);

                return $sub;
            });
        } catch (\Throwable $e) {
            foreach ($paths as $p) {
                Storage::disk(self::DISK)->delete($p);
            }
            throw $e;
        }
    }

    public function approve(User $admin, KycSubmission $sub): void
    {
        $this->decide($admin, $sub, 'verified', null);
    }

    public function reject(User $admin, KycSubmission $sub, string $reason): void
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new DealException('kyc_reason_required');
        }
        $this->decide($admin, $sub, 'rejected', mb_substr($reason, 0, 500));
    }

    /** The NID number for the admin review page. Null after the purge. */
    public function nidNumber(KycSubmission $sub): ?string
    {
        return $sub->nid_number_enc ? Crypt::decryptString($sub->nid_number_enc) : null;
    }

    /** Keyed hash (needs APP_KEY), so the stored value cannot be matched to a NID without the key. */
    private function nidHash(string $nid): string
    {
        return hash_hmac('sha256', $nid, (string) config('app.key'));
    }

    /** The decrypted image bytes, for the admin review page only. Null when the file is gone (purged). */
    public function image(KycSubmission $sub, string $which): ?string
    {
        $column = KycSubmission::IMAGES[$which] ?? null;
        $path = $column ? $sub->{$column} : null;
        if (! $path || ! Storage::disk(self::DISK)->exists($path)) {
            return null;
        }

        $bytes = base64_decode(Crypt::decryptString(Storage::disk(self::DISK)->get($path)), true);

        return $bytes === false || $bytes === '' ? null : $bytes;
    }

    /** Delete the images of decided submissions older than $days. Returns how many submissions were cleaned. */
    public function purge(int $days): int
    {
        if ($days <= 0) {
            return 0;
        }
        $n = 0;
        KycSubmission::query()->whereIn('status', ['verified', 'rejected'])->whereNull('files_purged_at')
            ->where('reviewed_at', '<', Carbon::now()->subDays($days))
            ->each(function (KycSubmission $s) use (&$n) {
                foreach (KycSubmission::IMAGES as $col) {
                    if ($s->{$col}) {
                        Storage::disk(self::DISK)->delete($s->{$col});
                    }
                }
                $s->update(['nid_front_path' => null, 'nid_back_path' => null, 'selfie_path' => null, 'nid_number_enc' => null, 'files_purged_at' => now()]);
                $n++;
            });

        return $n;
    }

    private function decide(User $admin, KycSubmission $sub, string $status, ?string $reason): void
    {
        if (! $admin->is_admin) {
            throw new DealException('not_admin');
        }

        DB::transaction(function () use ($admin, $sub, $status, $reason) {
            $s = KycSubmission::whereKey($sub->id)->lockForUpdate()->firstOrFail();
            if ($s->status !== 'pending') {
                throw new DealException('kyc_not_pending');
            }
            $s->update(['status' => $status, 'reject_reason' => $reason, 'reviewed_by' => $admin->id, 'reviewed_at' => now()]);
            $s->user->forceFill([
                'kyc_status' => $status,
                'kyc_verified_at' => $status === 'verified' ? now() : null,
            ]);
            // The number given with the NID fills an empty account number, unless another account has it.
            if ($status === 'verified' && ! $s->user->phone && ! User::where('phone', $s->phone)->exists()) {
                $s->user->phone = $s->phone;
            }
            $s->user->save();
            app(\App\Services\Telegram\AdminAlerts::class)->kycDecided($admin, $s, $status, $reason);
        });
    }

    private function store(User $user, UploadedFile $file): string
    {
        $path = 'kyc/'.$user->id.'/'.Str::uuid().'.enc';
        Storage::disk(self::DISK)->put($path, Crypt::encryptString(base64_encode((string) file_get_contents($file->getRealPath()))));

        return $path;
    }
}
