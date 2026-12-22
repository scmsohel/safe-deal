@php
    $editing = $deal !== null;
    $field = 'ui-input mt-1';
    $role = old('role', 'buyer');
@endphp
<x-layouts.app :title="($editing ? __('room.edit_deal') : __('room.new_deal')).' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-2xl px-4 py-10 sd-rise">
        <h1 class="text-3xl font-bold">{{ $editing ? __('room.edit_deal') : __('room.new_deal') }}</h1>
        <p class="mt-2 text-muted">{{ __('room.create_intro') }}</p>

        <form method="POST" action="{{ $editing ? route('deals.update', $deal->code) : route('deals.store') }}" class="mt-8 space-y-6" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif

            @unless ($editing)
                <fieldset>
                    <legend class="font-medium">{{ __('room.my_role') }}</legend>
                    <div class="mt-2 grid gap-3 sm:grid-cols-2">
                        @foreach (['buyer', 'seller'] as $r)
                            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-line bg-surface shadow-sm p-4 has-[:checked]:border-brand has-[:checked]:bg-brand-soft">
                                <input type="radio" name="role" value="{{ $r }}" @checked($role === $r) class="mt-1 size-4 accent-[var(--brand)]">
                                <span>
                                    <span class="block font-semibold">{{ __('room.i_am_'.$r) }}</span>
                                    <span class="block text-sm text-muted">{{ __('room.i_am_'.$r.'_help') }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endunless

            @unless ($editing)
                <script>
                    function userPicker(cfg) {
                        return {
                            q: '', results: [], open: false, picked: cfg.picked, idx: -1, timer: null, searched: false,
                            search() {
                                var self = this, q = this.q.trim().replace(/^@/, '');
                                clearTimeout(this.timer);
                                if (q.length < 2) { this.results = []; this.open = false; this.searched = false; return; }
                                this.timer = setTimeout(function () {
                                    fetch(cfg.url + '?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                                        .then(function (r) { return r.ok ? r.json() : null; })
                                        .then(function (j) { if (j) { self.results = j.users; self.idx = -1; self.searched = true; self.open = true; } })
                                        .catch(function () {});
                                }, 250);
                            },
                            pick(u) { this.picked = u; this.open = false; this.q = ''; this.results = []; },
                            clear() { this.picked = null; this.$nextTick(function () { document.getElementById('invitee_q').focus(); }); },
                            move(d) {
                                if (!this.results.length) { return; }
                                this.open = true;
                                this.idx = (this.idx + d + this.results.length) % this.results.length;
                            },
                            choose() { if (this.idx >= 0 && this.results[this.idx]) { this.pick(this.results[this.idx]); } },
                            meta(u) {
                                var parts = [];
                                if (u.district) { parts.push(u.district); }
                                parts.push(u.deals_done > 0 ? cfg.dealsDone.replace(':n', u.deals_done) : cfg.newUser);
                                if (u.rating !== null) { parts.push('★ ' + u.rating + ' (' + u.rating_count + ')'); }
                                return parts.join(' · ');
                            }
                        };
                    }
                </script>

                <div x-data="userPicker(@js(['url' => route('users.search'), 'picked' => $picked, 'dealsDone' => __('room.deals_done', ['n' => ':n']), 'newUser' => __('room.new_user')]))" class="relative"
                     @click.outside="open = false">
                    <label for="invitee_q" class="font-medium">{{ __('room.invitee_label') }}</label>
                    <input type="hidden" name="invitee" :value="picked ? picked.username : ''">

                    {{-- Chosen person --}}
                    <div x-show="picked" x-cloak class="mt-1 flex items-start justify-between gap-3 rounded-lg border border-brand bg-brand-soft p-3">
                        <div class="min-w-0">
                            <p class="font-semibold">
                                <span x-text="picked && picked.name"></span>
                                <span class="font-normal text-muted" x-text="picked ? '@' + picked.username : ''"></span>
                                <span x-show="picked && picked.verified" class="ml-1 rounded-full bg-brand px-2 py-0.5 text-xs font-semibold text-brand-fg">✓ {{ __('room.verified') }}</span>
                            </p>
                            <p class="text-sm text-muted" x-text="picked ? meta(picked) : ''"></p>
                        </div>
                        <button type="button" @click="clear()" class="shrink-0 rounded-lg border border-line px-3 py-1 text-sm hover:bg-bg">{{ __('room.change') }}</button>
                    </div>

                    {{-- Search box --}}
                    <div x-show="!picked">
                        <input id="invitee_q" type="text" x-model="q" @input="search()" autocomplete="off" role="combobox" aria-autocomplete="list"
                               :aria-expanded="open" aria-controls="invitee_list" placeholder="{{ __('room.invitee_placeholder') }}"
                               @keydown.down.prevent="move(1)" @keydown.up.prevent="move(-1)" @keydown.enter.prevent="if (open && idx >= 0) { choose(); }" @keydown.escape="open = false"
                               class="{{ $field }}">
                        <ul id="invitee_list" role="listbox" x-show="open" x-cloak class="absolute inset-x-0 z-30 mt-1 max-h-72 overflow-y-auto rounded-2xl border border-line bg-surface shadow-sm shadow-lg">
                            <template x-for="(u, i) in results" :key="u.username">
                                <li role="option" :aria-selected="i === idx" @mousedown.prevent="pick(u)" @mouseenter="idx = i"
                                    class="flex cursor-pointer items-center gap-3 px-3 py-2.5" :class="i === idx ? 'bg-brand-soft' : ''">
                                    <span class="sd-avatar" aria-hidden="true" x-text="u.name.charAt(0).toUpperCase()"></span>
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate font-semibold">
                                            <span x-text="u.name"></span>
                                            <span class="font-normal text-muted" x-text="'@' + u.username"></span>
                                        </span>
                                        <span class="block text-sm text-muted" x-text="meta(u)"></span>
                                    </span>
                                    <span class="flex shrink-0 flex-col items-end gap-1">
                                        <span x-show="u.verified" class="sd-tag sd-tag-good">✓ {{ __('room.verified') }}</span>
                                        <span x-show="u.rating !== null" class="sd-tag sd-tag-action" x-text="'★ ' + u.rating"></span>
                                    </span>
                                </li>
                            </template>
                            <li x-show="searched && results.length === 0" class="px-3 py-3 text-sm text-muted">{{ __('room.invitee_none') }}</li>
                        </ul>
                    </div>
                    <p class="mt-1 text-sm text-muted">{{ __('room.invitee_help') }}</p>
                </div>
            @endunless

            <div>
                <label for="title" class="font-medium">{{ __('room.title') }}</label>
                <input id="title" name="title" type="text" maxlength="120" required value="{{ old('title', $deal?->title) }}" class="{{ $field }}" placeholder="{{ __('room.title_example') }}">
            </div>

            <div>
                <label for="category" class="font-medium">{{ __('room.category') }}</label>
                <select id="category" name="category" required class="{{ $field }}">
                    @foreach (config('safedeal.categories') as $c)
                        <option value="{{ $c }}" @selected(old('category', $deal?->category) === $c)>{{ __('deal.categories.'.$c) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="amount" class="font-medium">{{ __('room.amount') }}</label>
                <input id="amount" name="amount" type="text" inputmode="numeric" required value="{{ old('amount', $deal?->amount) }}" class="{{ $field }}" placeholder="1500">
                <p class="mt-1 text-sm text-muted">{{ __('room.amount_help', ['min' => number_format((int) app(\App\Services\Settings\SettingsService::class)->get('deal_min')), 'max' => number_format(app(\App\Services\Deals\DealService::class)->maxAmountFor(auth()->user()))]) }}</p>
            </div>

            <div>
                <label for="description" class="font-medium">{{ __('room.description') }}</label>
                <textarea id="description" name="description" rows="4" maxlength="3000" required class="{{ $field }}">{{ old('description', $deal?->description) }}</textarea>
            </div>

            <div>
                <label for="terms" class="font-medium">{{ __('room.terms') }}</label>
                <textarea id="terms" name="terms" rows="4" maxlength="3000" required class="{{ $field }}">{{ old('terms', $deal?->terms) }}</textarea>
                <p class="mt-1 text-sm text-muted">{{ __('room.terms_help') }}</p>
            </div>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="sd-btn sd-btn-primary">{{ $editing ? __('room.save_changes') : __('room.create_deal') }}</button>
                <a href="{{ $editing ? route('deals.show', $deal->code) : route('deals.index') }}" class="sd-btn sd-btn-ghost">{{ __('room.back') }}</a>
            </div>
        </form>
    </div></section>
</x-layouts.app>
