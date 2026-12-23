@php $tz = config('safedeal.display_timezone'); @endphp
<x-layouts.app :title="__('kyc.review_title').' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-3xl px-4 py-5 sd-rise">
        <a href="{{ route('kyc.review') }}" class="text-sm text-muted hover:text-fg">&larr; {{ __('kyc.review_back') }}</a>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-2xl font-bold tracking-tight">{{ $s->full_name }}</h1>
            <span class="sd-tag {{ ['verified' => 'sd-tag-good', 'rejected' => 'sd-tag-bad', 'pending' => 'sd-tag-action'][$s->status] }}">{{ __('kyc.status_'.$s->status) }}</span>
        </div>

        <dl class="sd-facts mt-3">
            <div><dt>{{ __('kyc.user') }}</dt><dd>{{ '@'.$s->user->username }}</dd></div>
            <div><dt>{{ __('kyc.birth_date') }}</dt><dd>{{ $s->birth_date->format('d M Y') }}</dd></div>
            <div><dt>{{ __('kyc.nid_number') }}</dt><dd class="font-mono">{{ app(\App\Services\Kyc\KycService::class)->nidNumber($s) ?? '—' }}</dd></div>
            <div><dt>{{ __('kyc.phone') }}</dt><dd class="font-mono">{{ $s->phone }}</dd></div>
            <div><dt>{{ __('kyc.submitted') }}</dt><dd>{{ $s->created_at->timezone($tz)->format('d M Y, h:i A') }}</dd></div>
        </dl>

        <p class="ui-hint mt-3" style="opacity: 1">{{ __('kyc.review_check') }}</p>

        @if ($s->files_purged_at)
            <div class="sd-panel mt-3"><p class="text-muted">{{ __('kyc.images_gone') }}</p></div>
        @else
            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                @foreach (['front' => 'photo_front', 'back' => 'photo_back', 'selfie' => 'photo_selfie'] as $which => $label)
                    <figure class="sd-panel" style="padding: 10px">
                        <figcaption class="ui-lbl mb-2">{{ __('kyc.'.$label) }}</figcaption>
                        <a href="{{ route('kyc.review.image', [$s, $which]) }}" target="_blank" rel="noopener">
                            <img src="{{ route('kyc.review.image', [$s, $which]) }}" alt="{{ __('kyc.'.$label) }}" loading="lazy" class="w-full rounded-lg border border-line">
                        </a>
                    </figure>
                @endforeach
            </div>
        @endif

        @if ($s->status === 'pending')
            <div class="mt-5 grid gap-4 sm:grid-cols-2">
                <form method="POST" action="{{ route('kyc.review.approve', $s) }}" class="sd-panel" onsubmit="return confirm(@js(__('kyc.confirm_approve')))">
                    @csrf
                    <button type="submit" class="sd-btn sd-btn-primary sd-btn-block">{{ __('kyc.approve') }}</button>
                </form>
                <form method="POST" action="{{ route('kyc.review.reject', $s) }}" class="sd-panel space-y-3">
                    @csrf
                    <label for="reason" class="ui-lbl">{{ __('kyc.reject_reason') }}</label>
                    <textarea id="reason" name="reason" rows="2" maxlength="500" required class="ui-input"></textarea>
                    <button type="submit" class="sd-btn sd-btn-danger sd-btn-block">{{ __('kyc.reject') }}</button>
                </form>
            </div>
        @else
            <p class="mt-4 text-sm text-muted">{{ __('kyc.decided') }}: {{ $s->reviewed_at?->timezone($tz)->format('d M Y, h:i A') }} {{ __('kyc.by') }} {{ $s->reviewer?->username ?? $s->reviewer?->name }}
                @if ($s->reject_reason) · {{ __('kyc.reason') }}: {{ $s->reject_reason }} @endif</p>
        @endif
    </div></section>
</x-layouts.app>
