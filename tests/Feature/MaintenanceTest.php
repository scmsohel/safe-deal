<?php

use App\Exceptions\DealException;
use App\Services\Settings\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function maintOn(array $over = []): void
{
    app(SettingsService::class)->update($over + ['maintenance_on' => true]);
}

it('does nothing while the switch is off', function () {
    app(SettingsService::class)->update(['maintenance_stop_deals' => true]);

    expect(svc()->create(person(), 'seller', sellerTerms())->amount)->toBe(500);
});

it('pauses new deals, accepting and payments for users but not for admins', function () {
    $seller = person();
    $deal = svc()->create($seller, 'seller', sellerTerms());

    maintOn(['maintenance_stop_deals' => true, 'maintenance_stop_accept' => true, 'maintenance_stop_payments' => true, 'maintenance_message' => 'Back at 10 pm']);

    try {
        svc()->create(person(), 'seller', sellerTerms());
        $this->fail('should be paused');
    } catch (DealException $e) {
        expect($e->reason)->toBe('paused')->and($e->userMessage())->toBe('Back at 10 pm')->and($e->flash())->toHaveKey('popup');
    }
    expect(fn () => svc()->accept($deal, person()))->toThrow(DealException::class, 'paused');
    expect(svc()->create(admin(), 'seller', sellerTerms())->amount)->toBe(500);
});

it('lets running deals go on, and leaves unticked parts open', function () {
    $seller = person();
    $buyer = person();
    $deal = svc()->accept(svc()->create($seller, 'seller', sellerTerms()), $buyer);

    maintOn(['maintenance_stop_deals' => true, 'maintenance_stop_accept' => true, 'maintenance_stop_payments' => false]);

    // Payment is not ticked, so the buyer of the running deal can still pay.
    expect(svc()->submitPayment($deal, $buyer, 'bkash', '01712345678', 'TRX123ABC')->state->value)->toBe('verify');
});

it('stops new sign-ups with a message and shows the notice under the bell', function () {
    maintOn(['maintenance_stop_signups' => true]);

    $this->post(route('register.store'), ['name' => 'Rahim', 'email' => 'r@example.com', 'phone' => '01712345678', 'username' => 'rahim_9', 'password' => 'rahim2026', 'password_confirmation' => 'rahim2026'])
        ->assertSessionHas('popup');
    // The notice is under the bell, built from the switch; it goes away when the switch is off.
    $this->get('/')->assertSee(__('notice.maint_title'));
    app(SettingsService::class)->update(['maintenance_on' => false]);
    $this->get('/')->assertDontSee(__('notice.maint_title'));
});
