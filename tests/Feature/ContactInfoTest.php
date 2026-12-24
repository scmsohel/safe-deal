<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function contactUser(array $over = []): User
{
    static $n = 0;
    $n++;

    $user = User::factory()->create(['username' => "contact{$n}", 'profile_completed_at' => now()]);
    $user->forceFill(array_merge([
        'phone' => '0171100000'.$n, 'district' => 'Dhaka', 'address' => 'Road 1, Mirpur',
        'whatsapp' => '01711000000', 'payout_method' => 'bkash', 'payout_number' => '01711000000',
    ], $over))->save();

    return $user;
}

function contactForm(User $user, array $over = []): array
{
    return array_merge([
        'name' => 'Karim', 'username' => $user->username, 'district' => 'Dhaka', 'address' => 'Road 1, Mirpur',
        'whatsapp' => '01711-000000', 'telegram' => 'https://t.me/karim_01', 'payout_method' => 'bkash',
        'payout_number' => '01711000000', 'rules' => '1',
    ], $over);
}

it('does not save a profile without address and WhatsApp', function () {
    $user = contactUser();

    $this->actingAs($user)->put(route('profile.update'), contactForm($user, ['address' => '', 'whatsapp' => '']))
        ->assertSessionHasErrors(['address', 'whatsapp']);
});

it('saves the contact fields in a clean form', function () {
    $user = contactUser();

    $this->actingAs($user)->put(route('profile.update'), contactForm($user))->assertSessionHasNoErrors();

    expect($user->fresh())->whatsapp->toBe('01711000000')->telegram->toBe('karim_01');
});

it('gives the blue tick only with WhatsApp and address', function () {
    expect(contactUser(['kyc_status' => 'verified'])->isVerified())->toBeTrue()
        ->and(contactUser(['kyc_status' => 'verified', 'whatsapp' => null])->isVerified())->toBeFalse()
        ->and(contactUser(['kyc_status' => 'verified', 'address' => null])->isVerified())->toBeFalse();
});

it('does not let someone with missing details sell', function () {
    $this->actingAs(contactUser(['whatsapp' => null]))->post('/deals', [
        'role' => 'seller', 'title' => 'Logo design', 'category' => 'design',
        'description' => 'One logo.', 'terms' => 'PNG and source.', 'amount' => '500',
    ])->assertSessionHas('popup');
});

it('shows contacts on a profile only when the member allows it, and never the address', function () {
    $viewer = contactUser();
    $hidden = contactUser(['telegram' => 'secret_name']);
    $open = contactUser(['telegram' => 'open_name', 'show_phone' => true]);

    $this->actingAs($viewer)->get(route('profile.card', $hidden->username))
        ->assertOk()->assertDontSee('secret_name')->assertDontSee('Road 1, Mirpur');
    $this->actingAs($viewer)->get(route('profile.card', $open->username))
        ->assertOk()->assertSee('open_name')->assertDontSee('Road 1, Mirpur');
});
