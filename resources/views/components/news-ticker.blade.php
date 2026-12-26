@php
    $lines = app(\App\Services\Notices\TickerService::class)->lines();
    // Pixels per second, chosen by the admin. The script below turns it into a time for this screen's width.
    $speed = (int) app(\App\Services\Settings\SettingsService::class)->get('ticker_speed');
@endphp
@if ($lines)
    <div class="sd-ticker" role="region" aria-label="{{ __('ticker.label') }}">
        <span class="sd-ticker-label">{{ __('ticker.label') }}</span>
        <div class="sd-ticker-view">
            <div class="sd-ticker-track" data-speed="{{ $speed }}">
                <ul class="sd-ticker-list">
                    @foreach ($lines as $line)
                        <li>{{ $line }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    <script>
        (function () {
            var track = document.querySelector('.sd-ticker-track');
            // The same speed on a phone and on a wide screen: time = distance / speed.
            function set() { track.style.setProperty('--ticker-time', (track.scrollWidth / track.dataset.speed) + 's'); }
            set();
            window.addEventListener('load', set);
            window.addEventListener('resize', set);
        })();
    </script>
@endif
