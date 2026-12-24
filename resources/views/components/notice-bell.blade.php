@php($items = app(\App\Services\Notices\NoticeService::class)->items())
<div class="sd-bellwrap" x-data="noticeBell(@js(array_column($items, 'key')))" @click.outside="shown = false" @keydown.escape="shown = false">
    <button type="button" class="sd-iconbtn" @click="toggle()" :aria-expanded="shown" aria-label="{{ __('notice.bell') }}">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8a6 6 0 10-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.700 21a2 2 0 01-3.400 0"/></svg>
        <span class="sd-belldot" x-show="unread" x-cloak></span>
    </button>

    <div class="sd-bellpop" x-show="shown" x-cloak x-transition.opacity>
        <p class="sd-bellhead">{{ __('notice.title') }}</p>
        @forelse ($items as $it)
            <div class="sd-bellitem" x-data="{ more: false }">
                <button type="button" class="sd-bellrow" @click="more = !more" :aria-expanded="more">
                    <span class="sd-bellt">
                        <strong>{{ $it['title'] }}</strong>
                        @if ($it['date'])<small>{{ $it['date'] }}</small>@endif
                    </span>
                    <span class="sd-bellp" x-show="!more">{{ \Illuminate\Support\Str::limit(str_replace("\n", ' ', $it['body']), 70) }}</span>
                </button>
                <div class="sd-bellfull" x-show="more" x-cloak>{{ $it['body'] }}</div>
            </div>
        @empty
            <p class="sd-bellempty">{{ __('notice.empty') }}</p>
        @endforelse
    </div>
</div>

@once
    <script>
        // Remember which notices this browser has seen, so the red dot shows only for new ones.
        function noticeBell(keys) {
            var store = 'notices-seen';
            var seen = [];
            try { seen = JSON.parse(localStorage.getItem(store) || '[]'); } catch (e) {}
            return {
                shown: false,
                unread: keys.some(function (k) { return seen.indexOf(k) === -1; }),
                toggle: function () {
                    this.shown = !this.shown;
                    if (this.shown) {
                        this.unread = false;
                        try { localStorage.setItem(store, JSON.stringify(keys)); } catch (e) {}
                    }
                }
            };
        }
    </script>
@endonce
