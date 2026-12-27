<?php

namespace App\Services\Settings;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Admin-editable platform settings (fee, limits, deadlines, admin payment numbers).
 * Defaults live in config/safedeal.php, saved values in the `settings` table.
 * New deals copy these values with snapshot(), so later changes never touch running deals.
 */
class SettingsService
{
    /** @var array<string, string|null>|null */
    private ?array $stored = null;

    /** @return array<string, int|float|string> */
    public function all(): array
    {
        $result = [];

        foreach ($this->defaults() as $key => $default) {
            $result[$key] = $this->cast($key, $this->stored()[$key] ?? null, $default);
        }

        return $result;
    }

    public function get(string $key): int|float|string
    {
        return $this->all()[$key] ?? throw new \InvalidArgumentException("Unknown setting [{$key}]");
    }

    /**
     * Validate and save. Unknown keys are ignored.
     *
     * @param  array<string, mixed>  $input
     */
    public function update(array $input): void
    {
        $current = $this->all();
        $input = array_intersect_key($input, $current);
        // Check the new values together with the ones that stay as they are.
        $merged = array_merge($current, $input);

        Validator::make($merged, $this->rules())->validate();

        DB::transaction(function () use ($input, $merged) {
            foreach (array_keys($input) as $key) {
                DB::table('settings')->updateOrInsert(
                    ['key' => $key],
                    ['value' => (string) $merged[$key], 'updated_at' => now()],
                );
            }
        });

        $this->stored = null;
    }

    /**
     * Fee in whole taka for a deal amount: the percent fee, but at least fee_minimum.
     * Integer maths in basis points, rounded to the nearest taka.
     */
    public function feeFor(int $amount): int
    {
        $basisPoints = (int) round(((float) $this->get('fee_percent')) * 100);
        $fee = intdiv($amount * $basisPoints + 5000, 10000);

        return max($fee, (int) $this->get('fee_minimum'));
    }

    /**
     * The values a new deal copies and keeps for its whole life.
     *
     * @return array<string, int>
     */
    public function snapshot(int $amount): array
    {
        return [
            'fee_amount' => $this->feeFor($amount),
            'pay_hours' => (int) $this->get('pay_hours'),
            'verify_hours' => (int) $this->get('verify_hours'),
            'deliver_hours' => (int) $this->get('deliver_hours'),
            'check_hours' => (int) $this->get('check_hours'),
            'max_revisions' => (int) $this->get('max_revisions'),
        ];
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $hours = ['required', 'integer', 'min:1', 'max:720'];
        $number = ['nullable', 'regex:/^01[3-9]\d{8}$/'];
        $link = ['nullable', 'url:https', 'max:255'];
        $type = ['required', 'in:personal,agent'];

        return [
            'fee_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'fee_minimum' => ['required', 'integer', 'min:0', 'max:10000'],
            'deal_min' => ['required', 'integer', 'min:1'],
            'deal_max' => ['required', 'integer', 'gte:deal_min'],
            'new_account_deal_max' => ['required', 'integer', 'min:1', 'lte:deal_max'],
            'unverified_seller_deals' => ['required', 'integer', 'min:0', 'max:100'],
            'unverified_seller_max' => ['required', 'integer', 'min:1', 'lte:deal_max'],
            'telegram_token_enc' => ['nullable', 'string', 'max:500'],
            'telegram_webhook_secret_enc' => ['nullable', 'string', 'max:500'],
            'telegram_admin_user_id' => ['nullable', 'regex:/^\d{1,12}$/'],
            'telegram_chat_id' => ['nullable', 'regex:/^-?\d{5,20}$/'],
            'tg_alert_signup' => ['nullable', 'boolean'],
            'tg_alert_deal_events' => ['nullable', 'boolean'],
            'tg_alert_deal_admin' => ['nullable', 'boolean'],
            'tg_alert_kyc' => ['nullable', 'boolean'],
            'tg_alert_phone' => ['nullable', 'boolean'],
            'tg_alert_profile' => ['nullable', 'boolean'],
            'tg_alert_error' => ['nullable', 'boolean'],
            'tg_alert_disk' => ['nullable', 'boolean'],
            'tg_alert_rating' => ['nullable', 'boolean'],
            'tg_alert_suspicious' => ['nullable', 'boolean'],
            'tg_alert_daily' => ['nullable', 'boolean'],
            'tg_alert_support' => ['nullable', 'boolean'],
            'ticker_on' => ['nullable', 'boolean'],
            'ticker_show_users' => ['nullable', 'boolean'],
            'ticker_show_verified' => ['nullable', 'boolean'],
            'ticker_speed' => ['required', 'integer', 'min:20', 'max:300'],
            'beta_notice_on' => ['nullable', 'boolean'],
            'ticker_show_total' => ['nullable', 'boolean'],
            'ticker_show_today' => ['nullable', 'boolean'],
            'ticker_show_maintenance' => ['nullable', 'boolean'],
            'ticker_show_custom' => ['nullable', 'boolean'],
            'maintenance_on' => ['nullable', 'boolean'],
            'maintenance_stop_deals' => ['nullable', 'boolean'],
            'maintenance_stop_accept' => ['nullable', 'boolean'],
            'maintenance_stop_payments' => ['nullable', 'boolean'],
            'maintenance_stop_signups' => ['nullable', 'boolean'],
            'maintenance_stop_kyc' => ['nullable', 'boolean'],
            'maintenance_message' => ['nullable', 'string', 'max:300'],
            'new_account_deals' => ['required', 'integer', 'min:0', 'max:50'],
            'pay_hours' => $hours,
            'verify_hours' => $hours,
            'deliver_hours' => $hours,
            'check_hours' => $hours,
            'max_revisions' => ['required', 'integer', 'min:0', 'max:5'],
            'invite_days' => ['required', 'integer', 'min:1', 'max:60'],
            'admin_bkash_number' => $number,
            'admin_nagad_number' => $number,
            'admin_rocket_number' => $number,
            'admin_bkash_type' => $type,
            'admin_nagad_type' => $type,
            'admin_rocket_type' => $type,
            'welcome_on' => ['nullable', 'boolean'],
            'welcome_title_bn' => ['nullable', 'string', 'max:80'],
            'welcome_title_en' => ['nullable', 'string', 'max:80'],
            'welcome_msg_bn' => ['nullable', 'string', 'max:500'],
            'welcome_msg_en' => ['nullable', 'string', 'max:500'],
            'welcome_code' => ['nullable', 'regex:/^[A-Za-z0-9_-]{1,40}$/'],
            'contact_telegram' => $link,
            'contact_whatsapp' => $link,
            'contact_facebook' => $link,
        ];
    }

    /** @return array<string, int|float|string> */
    private function defaults(): array
    {
        return config('safedeal.settings_defaults');
    }

    /** @return array<string, string|null> */
    private function stored(): array
    {
        return $this->stored ??= DB::table('settings')->pluck('value', 'key')->all();
    }

    private function cast(string $key, ?string $value, int|float|string $default): int|float|string
    {
        if ($value === null) {
            return $default;
        }

        return match (true) {
            is_int($default) => (int) $value,
            is_float($default) => (float) $value,
            default => $value,
        };
    }
}
