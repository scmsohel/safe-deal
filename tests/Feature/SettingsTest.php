<?php

use App\Filament\Pages\Settings\FeeSettings;
use App\Filament\Pages\Settings\MaintenanceSettings;
use App\Filament\Pages\Settings\PaymentNumbersSettings;
use App\Filament\Pages\Settings\TimeLimitsSettings;
use App\Models\User;
use App\Services\Settings\SettingsService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function settings(): SettingsService
{
    return new SettingsService;
}

function adminUser(): User
{
    return User::factory()->create(['is_admin' => true]);
}

it('starts with the launch defaults: free, with limits and deadlines', function () {
    $s = settings()->all();

    expect($s['fee_percent'])->toBe(0.0)
        ->and($s['fee_minimum'])->toBe(0)
        ->and($s['new_account_deal_max'])->toBe(2000)
        ->and($s['deal_max'])->toBe(10000)
        ->and($s['pay_hours'])->toBe(12)
        ->and($s['verify_hours'])->toBe(2)
        ->and($s['deliver_hours'])->toBe(24)
        ->and($s['check_hours'])->toBe(24)
        ->and($s['max_revisions'])->toBe(2);
});

it('charges no fee at launch', function () {
    expect(settings()->feeFor(1500))->toBe(0);
});

it('works out the fee from percent and minimum', function (float $percent, int $minimum, int $amount, int $fee) {
    $s = settings();
    $s->update(['fee_percent' => $percent, 'fee_minimum' => $minimum]);

    expect($s->feeFor($amount))->toBe($fee);
})->with([
    '2 percent of 1500' => [2.0, 0, 1500, 30],
    '2.5 percent of 1500' => [2.5, 0, 1500, 38],   // 37.5 rounds up
    'minimum wins on a small deal' => [2.0, 20, 300, 20],
    'percent wins on a big deal' => [2.0, 20, 5000, 100],
    'zero percent but a minimum' => [0.0, 10, 500, 10],
]);

it('saves changes and reads them back', function () {
    settings()->update(['fee_percent' => 3, 'pay_hours' => 6, 'admin_bkash_number' => '01712345678']);

    $fresh = settings()->all();
    expect($fresh['fee_percent'])->toBe(3.0)
        ->and($fresh['pay_hours'])->toBe(6)
        ->and($fresh['admin_bkash_number'])->toBe('01712345678')
        ->and($fresh['deliver_hours'])->toBe(24);
});

it('rejects values that make no sense', function (array $bad) {
    settings()->update($bad);
})->with([
    'negative fee' => [['fee_percent' => -1]],
    'fee over 100' => [['fee_percent' => 101]],
    'zero hours' => [['pay_hours' => 0]],
    'too many revisions' => [['max_revisions' => 9]],
    'max below min' => [['deal_max' => 10]],
    'new account limit above the normal limit' => [['new_account_deal_max' => 20000]],
    'bad payment number' => [['admin_nagad_number' => '12345']],
])->throws(ValidationException::class);

it('ignores unknown keys', function () {
    settings()->update(['fee_percent' => 1, 'is_admin' => 1, 'nonsense' => 'x']);

    expect(settings()->all())->not->toHaveKeys(['is_admin', 'nonsense']);
});

it('copies the settings onto a new deal so later changes do not touch it', function () {
    $s = settings();
    $s->update(['fee_percent' => 2, 'pay_hours' => 10]);

    $snapshot = $s->snapshot(1500);
    $s->update(['fee_percent' => 5, 'pay_hours' => 3]);

    expect($snapshot)->toMatchArray(['fee_amount' => 30, 'pay_hours' => 10, 'deliver_hours' => 24, 'max_revisions' => 2])
        ->and($s->snapshot(1500)['fee_amount'])->toBe(75);
});

it('lets an admin open every settings page and blocks everyone else', function () {
    $pages = ['maintenance', 'fee', 'limits', 'time', 'numbers', 'contact', 'telegram', 'alerts', 'ticker', 'welcome'];
    foreach ($pages as $p) {
        $this->actingAs(adminUser())->get("/admin/settings/{$p}")->assertOk();
    }

    auth()->logout();
    foreach ($pages as $p) {
        $this->actingAs(User::factory()->create(['is_admin' => false]))->get("/admin/settings/{$p}")->assertForbidden();
    }
});

it('saves settings from the admin page', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::actingAs(adminUser())
        ->test(FeeSettings::class)
        ->fillForm(['fee_percent' => 4])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::actingAs(adminUser())
        ->test(TimeLimitsSettings::class)
        ->fillForm(['deliver_hours' => 48])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(settings()->get('fee_percent'))->toBe(4.0)
        ->and(settings()->get('deliver_hours'))->toBe(48);
});

it('shows the buyer the number type and only the methods the admin set', function () {
    settings()->update(['admin_nagad_number' => '01812345678', 'admin_nagad_type' => 'agent']);

    expect(settings()->get('admin_nagad_type'))->toBe('agent');
    expect(fn () => settings()->update(['admin_nagad_type' => 'shop']))->toThrow(Illuminate\Validation\ValidationException::class);
});

it('saves a payment number with its method and type from the admin page', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::actingAs(adminUser())
        ->test(PaymentNumbersSettings::class)
        ->fillForm(['accounts' => [['method' => 'rocket', 'type' => 'agent', 'number' => '01912345678']]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(settings()->get('admin_rocket_number'))->toBe('01912345678')
        ->and(settings()->get('admin_rocket_type'))->toBe('agent')
        ->and(settings()->get('admin_bkash_number'))->toBe('');
});

it('keeps the maintenance part choices saved while the master switch is off', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));

    Livewire::actingAs(adminUser())
        ->test(MaintenanceSettings::class)
        ->fillForm(['maintenance_on' => false, 'maintenance_stop_kyc' => true, 'maintenance_stop_deals' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(settings()->get('maintenance_on'))->toBe(0)
        ->and(settings()->get('maintenance_stop_kyc'))->toBe(1)
        ->and(settings()->get('maintenance_stop_deals'))->toBe(0);
});
