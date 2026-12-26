@php
    $lines = app(\App\Services\Notices\TickerService::class)->lines();
    // Longer text scrolls for longer, so the speed stays calm.
    $seconds = max(18, (int) round(mb_strlen(implode(' ', $lines)) * 0.32));
@endphp
@if ($lines)
    <div class="sd-ticker" role="region" aria-label="{{ __('ticker.label') }}">
        <span class="sd-ticker-label">{{ __('ticker.label') }}</span>
        <div class="sd-ticker-view">
            <div class="sd-ticker-track" style="--ticker-time: {{ $seconds }}s">
                @foreach ([0, 1] as $copy)
                    <ul class="sd-ticker-list" @if ($copy) aria-hidden="true" @endif>
                        @foreach ($lines as $line)
                            <li>{{ $line }}</li>
                        @endforeach
                    </ul>
                @endforeach
            </div>
        </div>
    </div>
@endif
