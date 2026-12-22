<details class="mt-6 rounded-2xl border border-line bg-surface shadow-sm p-4">
    <summary class="cursor-pointer font-semibold">{{ __('room.admin_tools') }}</summary>
    <div class="mt-4 grid gap-5 sm:grid-cols-2">
        @if ($deal->due_at)
            <x-deals.action :deal="$deal" action="extend" :label="__('room.extend')" tone="neutral">
                <div class="grid grid-cols-3 gap-2">
                    <div>
                        <label for="ext_hours" class="text-sm font-medium">{{ __('room.hours') }}</label>
                        <input id="ext_hours" name="hours" type="text" inputmode="numeric" required value="12" class="{{ $field }}">
                    </div>
                    <div class="col-span-2">
                        <label for="ext_reason" class="text-sm font-medium">{{ __('room.reason') }}</label>
                        <input id="ext_reason" name="reason" type="text" required maxlength="1000" class="{{ $field }}">
                    </div>
                </div>
            </x-deals.action>
        @endif
        <x-deals.action :deal="$deal" action="admin-cancel" :label="__('room.admin_cancel')" tone="danger" :confirm="__('room.confirm_admin_cancel')">
            <label for="cancel_note" class="text-sm font-medium">{{ __('room.admin_cancel_note') }}</label>
            <input id="cancel_note" name="note" type="text" required maxlength="1000" class="{{ $field }}">
            <p class="text-xs text-muted">{{ __('room.admin_cancel_help') }}</p>
        </x-deals.action>
    </div>
</details>
