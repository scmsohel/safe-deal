@props(['user', 'download' => false])
{{-- Visiting-card style summary of one member. Only real numbers, and the phone only if the member allows it. --}}
@php
    $info = app(\App\Services\Users\UserCardService::class)->card($user);
    $url = route('profile.card', $user->username);
    $qr = (new \chillerlan\QRCode\QRCode(new \chillerlan\QRCode\QROptions(['addQuietzone' => false, 'drawLightModules' => false])))->render($url);
    $initial = mb_strtoupper(mb_substr($user->name ?: $user->username, 0, 1));
    $phone = $user->show_phone ? $user->phone : null;
    $since = __('card.since', ['date' => $user->created_at->locale(app()->getLocale())->translatedFormat('M Y')]);
    $rating = $info['rating'] !== null ? number_format($info['rating'], 1).' ('.$info['rating_count'].')' : __('card.no_rating');
    $seal = $info['admin'] ? '★ '.__('room.admin') : ($info['verified'] ? __('room.verified') : __('room.unverified'));
    $tick = $info['verified'] && ! $info['admin'];
    $data = [
        'site' => __('common.site_name'), 'seal' => $seal, 'verified' => $tick,
        'name' => $user->name, 'handle' => '@'.$user->username.($info['district'] ? ' · '.$info['district'] : ''),
        'phone' => $phone, 'initial' => $initial, 'avatar' => $user->avatar_url,
        'done' => $info['deals_done'], 'orders' => __('card.orders'), 'rating' => $rating, 'since' => $since,
        'qr' => $qr, 'file' => 'safedeal-'.$user->username.'.png',
    ];
@endphp
<div {{ $attributes->class(['pc-wrap']) }}>
    <article class="pc">
        <div class="pc-top">
            <b>{{ __('common.site_name') }}</b>
            <span @class(['pc-seal', 'is-on' => $tick, 'is-admin' => $info['admin']])>{{ $tick ? '✓ ' : '' }}{{ $seal }}</span>
        </div>
        <div class="pc-mid">
            <span class="pc-face">
                @if ($user->avatar_url)
                    <img src="{{ $user->avatar_url }}" alt="" referrerpolicy="no-referrer">
                @else
                    <span aria-hidden="true">{{ $initial }}</span>
                @endif
                <x-verified-badge :on="$info['verified']" :admin="$info['admin']" :size="20" />
            </span>
            <div class="pc-who">
                <a href="{{ $url }}" class="pc-name">{{ $user->name }}</a>
                <p>{{ $data['handle'] }}</p>
                @if ($phone)
                    <a href="tel:{{ $phone }}" class="pc-phone"><x-sd-icon name="call" :size="13" />{{ $phone }}</a>
                @endif
            </div>
            <img class="pc-qr" src="{{ $qr }}" alt="{{ __('card.qr') }}" width="64" height="64">
        </div>
        <div class="pc-foot">
            <span><b>{{ $info['deals_done'] }}</b> {{ __('card.orders') }}</span>
            <span><i>★</i> <b>{{ $rating }}</b></span>
            <span>{{ $since }}</span>
        </div>
    </article>

    @if ($download)
        <div class="pc-actions" x-data="{ copied: false }">
            <button type="button" class="sd-btn sd-btn-primary sd-btn-sm" data-card="{{ json_encode($data) }}" @click="window.sdSaveCard?.($el)">{{ __('card.download') }}</button>
            <button type="button" class="sd-btn sd-btn-sm pc-link"
                    @click="navigator.clipboard?.writeText(@js($url)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                    x-text="copied ? @js(__('room.copied')) : @js(__('card.copy_link'))">{{ __('card.copy_link') }}</button>
        </div>
    @endif
</div>
