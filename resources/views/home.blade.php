<x-layouts.app>
    <section class="mx-auto max-w-6xl px-4 py-16 sm:py-24">
        <div class="max-w-3xl">
            <p class="mb-4 inline-flex rounded-full bg-brand-soft px-3 py-1 text-sm font-medium text-brand">{{ __('common.tagline') }}</p>
            <h1 class="text-4xl font-extrabold leading-tight sm:text-6xl">{{ __('home.hero_title') }}</h1>
            <p class="mt-6 max-w-2xl text-lg text-muted">{{ __('home.hero_text') }}</p>
            <a href="#how" class="mt-8 inline-flex items-center rounded-lg bg-brand px-5 py-3 font-semibold text-brand-fg transition hover:opacity-90">
                {{ __('home.hero_cta') }}
            </a>
        </div>
    </section>

    <section id="how" class="border-t border-line bg-surface">
        <div class="mx-auto max-w-6xl px-4 py-16">
            <h2 class="text-3xl font-bold">{{ __('home.how_title') }}</h2>
            <p class="mt-2 text-muted">{{ __('home.how_text') }}</p>
            <ol class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (__('home.steps') as $i => $step)
                    <li class="rounded-xl border border-line bg-bg p-5">
                        <span class="grid size-9 place-items-center rounded-full bg-brand font-head font-bold text-brand-fg">{{ $i + 1 }}</span>
                        <h3 class="mt-4 text-lg font-semibold">{{ $step['title'] }}</h3>
                        <p class="mt-2 text-sm text-muted">{{ $step['text'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section id="safety" class="border-t border-line">
        <div class="mx-auto max-w-6xl px-4 py-16">
            <h2 class="text-3xl font-bold">{{ __('home.safety_title') }}</h2>
            <p class="mt-2 text-muted">{{ __('home.safety_text') }}</p>
            <div class="mt-10 grid gap-6 sm:grid-cols-2">
                @foreach (__('home.safety') as $item)
                    <div class="rounded-xl border border-line bg-surface p-5">
                        <h3 class="text-lg font-semibold">{{ $item['title'] }}</h3>
                        <p class="mt-2 text-sm text-muted">{{ $item['text'] }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</x-layouts.app>
