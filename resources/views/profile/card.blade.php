<x-layouts.app :title="$person->name.' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-md px-4 py-8 sd-rise">
        <x-profile-card :user="$person" :download="true" />
        <p class="mt-4 text-center text-sm text-muted">{{ __('card.public_note') }}</p>
        @if (auth()->id() === $person->id)
            <p class="mt-2 text-center text-sm"><a href="{{ route('profile.edit') }}" class="text-brand underline">{{ __('card.edit') }}</a></p>
        @endif
    </div></section>
</x-layouts.app>
