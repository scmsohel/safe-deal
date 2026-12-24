<?php

namespace App\Services\Settings;

use App\Exceptions\DealException;
use App\Models\User;

/**
 * The admin's maintenance switch (owner, 2026-12-24). When it is on, the parts the admin ticked are paused for everyone
 * except admins. Running deals can always go on (deliver, confirm, dispute, payout): only the "start" doors close.
 * This is separate from `artisan down`, which closes the whole site for a few minutes during an update.
 */
class Maintenance
{
    /** Parts of the site the admin can pause. Each has the setting `maintenance_stop_<name>` and a label in lang deal.maint_services. */
    public const SERVICES = ['deals', 'accept', 'payments', 'signups', 'kyc'];

    public function __construct(private SettingsService $settings) {}

    public function isOn(): bool
    {
        return (int) $this->settings->get('maintenance_on') === 1;
    }

    public function stops(string $service): bool
    {
        return $this->isOn() && (int) $this->settings->get('maintenance_stop_'.$service) === 1;
    }

    /** @return list<string> */
    public function stopped(): array
    {
        return array_values(array_filter(self::SERVICES, fn (string $s) => $this->stops($s)));
    }

    /** Throws when this part is paused. Admins are never stopped. */
    public function assertOpen(string $service, ?User $user = null): void
    {
        if ($user?->is_admin || ! $this->stops($service)) {
            return;
        }
        throw new DealException('paused', ['message' => $this->message()]);
    }

    /** For the banner. Null when the switch is off. @return array{message: string, stopped: list<string>}|null */
    public function notice(): ?array
    {
        if (! $this->isOn()) {
            return null;
        }

        return ['message' => $this->message(), 'stopped' => $this->stopped()];
    }

    private function message(): string
    {
        $text = trim((string) $this->settings->get('maintenance_message'));

        return $text !== '' ? $text : __('deal.paused_default');
    }
}
