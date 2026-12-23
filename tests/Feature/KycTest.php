<?php

use App\Models\KycSubmission;
use App\Models\User;
use App\Services\Deals\DealService;
use App\Services\Kyc\KycService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
});

function kycUser(array $over = []): User
{
    return User::factory()->create(array_merge(['username' => 'rahim_01', 'phone' => '01712345678', 'profile_completed_at' => now()], $over));
}

function kycAdmin(): User
{
    static $n = 0;

    return User::factory()->create(['is_admin' => true, 'username' => 'boss_'.++$n, 'profile_completed_at' => now()]);
}

function sendKyc(User $user, array $over = [])
{
    return test()->actingAs($user)->post('/verify', array_merge([
        'full_name' => 'Rahim Uddin', 'birth_date' => '1995-04-10', 'phone' => '01712345678', 'confirm' => '1',
        'nid_front' => UploadedFile::fake()->image('f.jpg', 800, 500),
        'nid_back' => UploadedFile::fake()->image('b.jpg', 800, 500),
        'selfie' => UploadedFile::fake()->image('s.jpg', 600, 600),
    ], $over));
}

it('takes the documents, keeps the images encrypted and marks the person as waiting', function () {
    $user = kycUser();

    sendKyc($user)->assertRedirect(route('kyc.show'))->assertSessionHas('status');

    $sub = KycSubmission::first();
    expect($sub->status)->toBe('pending')->and($user->fresh()->kyc_status)->toBe('pending');

    foreach (KycSubmission::IMAGES as $col) {
        Storage::disk('local')->assertExists($sub->{$col});
        // Not a readable image on disk: it is encrypted.
        expect(@getimagesizefromstring(Storage::disk('local')->get($sub->{$col})))->toBeFalse();
    }
    expect(app(KycService::class)->image($sub, 'front'))->not->toBeNull();
});

it('refuses a second request while one is waiting, a minor, a bad phone and a missing photo', function () {
    $user = kycUser();
    sendKyc($user, ['birth_date' => now()->subYears(17)->toDateString()])->assertSessionHasErrors('birth_date');
    sendKyc($user, ['phone' => '12345'])->assertSessionHasErrors('phone');
    sendKyc($user, ['nid_back' => null])->assertSessionHasErrors('nid_back');
    sendKyc($user, ['confirm' => null])->assertSessionHasErrors('confirm');
    expect(KycSubmission::count())->toBe(0);

    sendKyc($user)->assertSessionHasNoErrors();
    sendKyc($user)->assertSessionHas('error');
    expect(KycSubmission::count())->toBe(1);
});

it('only lets an admin see the list and the images', function () {
    $user = kycUser();
    sendKyc($user);
    $sub = KycSubmission::first();

    $this->actingAs($user)->get('/kyc-review')->assertNotFound();
    $this->actingAs($user)->get("/kyc-review/{$sub->id}/img/front")->assertNotFound();
    $this->actingAs($user)->post("/kyc-review/{$sub->id}/approve")->assertNotFound();
    expect($user->fresh()->kyc_status)->toBe('pending');

    auth()->logout();
    $this->get("/kyc-review/{$sub->id}/img/front")->assertRedirect();

    $admin = kycAdmin();
    $this->actingAs($admin)->withoutVite()->get('/kyc-review')->assertOk()->assertSee('Rahim Uddin');
    $res = $this->actingAs($admin)->get("/kyc-review/{$sub->id}/img/front")->assertOk();
    expect($res->headers->get('Content-Type'))->toBe('image/jpeg')
        ->and($res->headers->get('Cache-Control'))->toContain('no-store');
});

it('approves: the person is verified and gets the seal', function () {
    $user = kycUser();
    sendKyc($user);
    $sub = KycSubmission::first();

    $this->actingAs(kycAdmin())->post("/kyc-review/{$sub->id}/approve")->assertRedirect(route('kyc.review'));

    $user = $user->fresh();
    expect($user->kyc_status)->toBe('verified')->and($user->kyc_verified_at)->not->toBeNull()->and($user->isVerified())->toBeTrue()
        ->and($sub->fresh()->status)->toBe('verified')->and($sub->fresh()->reviewed_by)->not->toBeNull();

    // Decided once only.
    $this->actingAs(kycAdmin())->post("/kyc-review/{$sub->id}/reject", ['reason' => 'x'])->assertSessionHas('error');
    expect($user->fresh()->kyc_status)->toBe('verified');
});

it('rejects with a reason and lets the person send again', function () {
    $user = kycUser();
    sendKyc($user);
    $sub = KycSubmission::first();
    $admin = kycAdmin();

    $this->actingAs($admin)->post("/kyc-review/{$sub->id}/reject", ['reason' => ' '])->assertSessionHas('error');
    expect($user->fresh()->kyc_status)->toBe('pending');

    $this->actingAs($admin)->post("/kyc-review/{$sub->id}/reject", ['reason' => 'The photo is blurry'])->assertRedirect();
    expect($user->fresh()->kyc_status)->toBe('rejected')->and($sub->fresh()->reject_reason)->toBe('The photo is blurry');

    $user = $user->fresh();
    $this->actingAs($user)->withoutVite()->get('/verify')->assertOk()->assertSee('The photo is blurry');
    sendKyc($user)->assertSessionHasNoErrors();
    expect(KycSubmission::count())->toBe(2)->and($user->fresh()->kyc_status)->toBe('pending');
});

it('stops deals until the person is verified, when the owner turns the rule on', function () {
    $user = kycUser();
    $terms = ['title' => 'Logo', 'category' => config('safedeal.categories')[0], 'description' => 'D', 'terms' => 'T', 'amount' => 500];

    expect(app(DealService::class)->create($user, 'buyer', $terms))->not->toBeNull();

    config(['safedeal.require_kyc' => true]);
    try {
        app(DealService::class)->create($user, 'buyer', $terms);
        $reason = null;
    } catch (App\Exceptions\DealException $e) {
        $reason = $e->reason;
    }
    expect($reason)->toBe('kyc_required');

    $user->forceFill(['kyc_status' => 'verified'])->save();
    expect(app(DealService::class)->create($user->fresh(), 'buyer', $terms))->not->toBeNull();
});

it('deletes the images some days after the decision, and keeps the details', function () {
    $user = kycUser();
    sendKyc($user);
    $sub = KycSubmission::first();
    app(KycService::class)->approve(kycAdmin(), $sub);
    $paths = collect(KycSubmission::IMAGES)->map(fn ($c) => $sub->fresh()->{$c});

    expect(app(KycService::class)->purge(90))->toBe(0);

    $sub->update(['reviewed_at' => now()->subDays(91)]);
    expect(app(KycService::class)->purge(90))->toBe(1);
    $paths->each(fn ($p) => Storage::disk('local')->assertMissing($p));
    expect($sub->fresh()->files_purged_at)->not->toBeNull()->and($sub->fresh()->nid_front_path)->toBeNull()->and($sub->fresh()->full_name)->toBe('Rahim Uddin');
});
