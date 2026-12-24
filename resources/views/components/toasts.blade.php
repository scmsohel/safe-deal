{{-- One-time messages after an action. Success leaves by itself; an error stays until closed. --}}
@if (session('status') || session('error'))
    <div class="sd-toasts">
        @foreach (['status' => 'ok', 'error' => 'bad'] as $key => $tone)
            @if (session($key))
                <div class="sd-toast sd-toast-{{ $tone }}" role="{{ $tone === 'bad' ? 'alert' : 'status' }}"
                     x-data="{ show: true }" x-show="show" x-transition.opacity.duration.300ms
                     @if ($tone === 'ok') x-init="setTimeout(() => show = false, 5000)" @endif>
                    <span class="sd-toast-mark" aria-hidden="true">{{ $tone === 'ok' ? '✓' : '!' }}</span>
                    <p>{{ session($key) }}</p>
                    <button type="button" @click="show = false" aria-label="{{ __('common.close') }}">×</button>
                </div>
            @endif
        @endforeach
    </div>
@endif
