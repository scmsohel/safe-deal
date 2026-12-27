<?php

use App\Enums\DealState;
use App\Exceptions\DealException;
use App\Models\ServiceReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

it('lets the buyer and the seller each rate Safe Deal once after the deal is done', function () {
    [$deal, $buyer, $seller] = dealIn(DealState::Done);

    svc()->rateService($deal, $buyer, 4.5, 'Quick and clear');
    svc()->rateService($deal->fresh(), $seller, 5);

    expect(ServiceReview::count())->toBe(2)
        ->and(ServiceReview::where('user_id', $buyer->id)->first()->stars)->toBe(4.5);
    expect(fn () => svc()->rateService($deal->fresh(), $buyer, 5))->toThrow(DealException::class);
    expect(ServiceReview::count())->toBe(2);
});

it('refuses a review before the deal is done, from a stranger, and with wrong stars', function () {
    [$deal, $buyer] = dealIn(DealState::Deliver);
    expect(fn () => svc()->rateService($deal, $buyer, 5))->toThrow(DealException::class);

    [$done, $b] = dealIn(DealState::Done);
    expect(fn () => svc()->rateService($done, person(), 5))->toThrow(DealException::class);
    expect(fn () => svc()->rateService($done, $b, 0.5))->toThrow(DealException::class);
    expect(fn () => svc()->rateService($done, $b, 3.3))->toThrow(DealException::class);
    expect(fn () => svc()->rateService($done, $b, 5, str_repeat('a', 501)))->toThrow(DealException::class);
    expect(ServiceReview::count())->toBe(0);
});

it('keeps the review separate from the rating of the other person', function () {
    [$deal, $buyer, $seller] = dealIn(DealState::Done);
    svc()->rateService($deal, $buyer, 2);

    expect($deal->ratings()->count())->toBe(0);
    svc()->rate($deal->fresh(), $buyer, 5);   // rating the seller is still possible
    expect($deal->ratings()->count())->toBe(1);
});

it('shows the form on the finished deal page, and the own review afterwards', function () {
    [$deal, $buyer] = dealIn(DealState::Done);

    $this->withoutVite()->actingAs($buyer)->post(route('deals.act', [$deal->code, 'rate-service']), ['stars' => '4', 'comment' => 'Nice work'])->assertRedirect();

    expect(ServiceReview::first()->comment)->toBe('Nice work');
    $this->withoutVite()->actingAs($buyer)->get(route('deals.show', $deal->code))->assertOk()->assertSee('Nice work');
});

it('tells the admin on Telegram about a low review of Safe Deal', function () {
    config(['services.telegram.token' => '123456:SECRET_TOKEN', 'services.telegram.admin_chat_id' => '99887766']);
    Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => ['message_id' => 1]])]);
    [$deal, $buyer] = dealIn(DealState::Done);

    svc()->rateService($deal, $buyer, 1.5, 'Too slow');

    $text = collect(Http::recorded())->map(fn ($p) => $p[0]->data()['text'] ?? '')->implode("\n");
    expect($text)->toContain('Safe Deal-কে কম রেটিং')->toContain('Too slow');
});
