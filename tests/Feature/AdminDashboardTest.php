<?php

use App\Filament\Widgets\PendingWork;
use App\Filament\Widgets\SiteNumbers;
use App\Models\Deal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('shows the admin the income, deal and member numbers and the waiting work', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();

    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('Safe Deal')
        ->assertSee(__('admin.work_heading'))->assertSee(__('admin.income_total'));

    Livewire::test(PendingWork::class)->assertSee(__('admin.work_payments'))->assertSee(__('admin.work_none'));
    Livewire::test(SiteNumbers::class)->assertSee('৳0')->assertSee(__('admin.users_registered'));
});

it('counts only the fee of completed deals as income', function () {
    $admin = User::factory()->create();
    $admin->forceFill(['is_admin' => true])->save();
    $buyer = User::factory()->create(['profile_completed_at' => now()]);
    $seller = User::factory()->create(['profile_completed_at' => now()]);
    $deal = fn (string $state, int $fee) => (new Deal)->forceFill([
        'code' => 'd'.$fee, 'creator_id' => $buyer->id, 'buyer_id' => $buyer->id, 'seller_id' => $seller->id,
        'title' => 'Logo', 'category' => 'design', 'description' => 'One logo.', 'terms' => 'PNG.',
        'amount' => 1000, 'fee_amount' => $fee, 'fee_payer' => 'buyer', 'state' => $state, 'state_changed_at' => now(), 'completed_at' => $state === 'done' ? now() : null,
        'pay_hours' => 24, 'verify_hours' => 24, 'deliver_hours' => 24, 'check_hours' => 24, 'max_revisions' => 2,
    ])->save();
    $deal('done', 37);
    $deal('cancelled', 91);
    $deal('payout', 53);

    $this->actingAs($admin);
    Livewire::test(SiteNumbers::class)->assertSee('৳37')->assertDontSee('৳91')->assertDontSee('৳90')->assertDontSee('৳53');
});
