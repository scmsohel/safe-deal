<?php

use App\Models\KycSubmission;
use App\Models\PhoneRequest;
use App\Services\Kyc\KycService;
use App\Services\Users\PhoneRequestService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function tgOn(): void
{
    config(['services.telegram.token' => '123456:SECRET_TOKEN', 'services.telegram.admin_chat_id' => '99887766']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
}

function sentText(): array
{
    return collect(Http::recorded())->map(fn ($pair) => $pair[0]->data()['text'] ?? '')->all();
}

it('tells the admin about a NID request, its approval and its rejection with the reason, and never the NID number', function () {
    Storage::fake('local');
    $user = kycUser();
    tgOn();

    sendKyc($user);
    $sub = KycSubmission::first();
    app(KycService::class)->reject(kycAdmin(), $sub, 'Photo is blurry');
    sendKyc($user->fresh());
    app(KycService::class)->approve(kycAdmin(), KycSubmission::latest('id')->first());

    $all = implode("\n---\n", sentText());
    expect($all)->toContain('নতুন পরিচয় যাচাইয়ের আবেদন')
        ->toContain('পরিচয় যাচাই বাতিল')->toContain('Photo is blurry')
        ->toContain('পরিচয় যাচাই অনুমোদিত')
        ->toContain('@rahim_01')
        ->not->toContain('1990123456789')->not->toContain('SECRET_TOKEN');
});

it('tells the admin about a mobile number change request and the decision', function () {
    $user = person(['phone' => '01712345600']);
    tgOn();

    $phones = app(PhoneRequestService::class);
    $phones->ask($user, '01812345611');
    $request = PhoneRequest::first();
    $phones->reject(admin(), $request, 'Not your number');

    $all = implode("\n---\n", sentText());
    expect($all)->toContain('মোবাইল নম্বর বদলের আবেদন')->toContain('মোবাইল নম্বর বাতিল')->toContain('Not your number')
        ->not->toContain('01812345611');
});

it('tells the admin when name, username or payout number change, with the payout number hidden, but not at the first fill-in', function () {
    $user = person(['profile_completed_at' => null, 'name' => 'Old Name', 'district' => null]);
    tgOn();

    // First fill-in: no alert.
    $this->actingAs($user)->put('/profile', validProfile(['username' => 'first_name_1', 'name' => 'Old Name']));
    expect(sentText())->toBe([]);

    $this->actingAs($user->fresh())->put('/profile', validProfile(['username' => 'first_name_1', 'name' => 'New Name', 'payout_number' => '01999999999']));

    $all = implode("\n", sentText());
    expect($all)->toContain('নিরাপত্তার জন্য জরুরি তথ্য বদলেছে')->toContain('Old Name')->toContain('New Name')
        ->toContain('01*******99')->not->toContain('01999999999');
});
