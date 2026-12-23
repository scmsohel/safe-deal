@php
    $field = 'ui-input mt-1';
    $status = $user->kyc_status;
    $canSend = in_array($status, ['none', 'rejected'], true);
    $keep = (int) config('safedeal.kyc_keep_days');
    $tone = ['verified' => 'sd-tag-good', 'rejected' => 'sd-tag-bad', 'pending' => 'sd-tag-action', 'none' => ''][$status] ?? '';
@endphp
<x-layouts.app :title="__('kyc.title').' | '.__('common.site_name')">
    <section class="sd-page"><div class="mx-auto max-w-2xl px-4 py-5 sd-rise">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-2xl font-bold tracking-tight">{{ __('kyc.title') }}</h1>
            <span class="sd-tag {{ $tone }}">{{ __('kyc.status_'.$status) }}</span>
        </div>
        <p class="mt-1 max-w-2xl text-[13.5px] text-muted">{{ __('kyc.intro') }}</p>

        @if ($status === 'pending')
            <div class="sd-panel mt-4"><p>{{ __('kyc.pending_text') }}</p></div>
        @elseif ($status === 'verified')
            <div class="sd-panel mt-4 flex items-center gap-3"><x-verified-badge :on="true" :size="28" /><p>{{ __('kyc.verified_text') }}</p></div>
        @endif

        @if ($status === 'rejected' && $last)
            <div class="sd-panel mt-4" style="border-color: var(--bad)">
                <p class="font-semibold">{{ __('kyc.rejected_text') }}</p>
                <p class="mt-2 text-sm"><span class="font-semibold">{{ __('kyc.reason') }}:</span> {{ $last->reject_reason }}</p>
            </div>
        @endif

        @if ($canSend)
            <form method="POST" action="{{ route('kyc.submit') }}" enctype="multipart/form-data" class="sd-panel mt-4 space-y-5" novalidate
                  x-data="kycForm()" @submit="busy = true">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="full_name" class="ui-lbl">{{ __('kyc.full_name') }}</label>
                        <input id="full_name" name="full_name" type="text" maxlength="80" required autocomplete="name" value="{{ old('full_name', $user->name) }}" class="{{ $field }}">
                        @error('full_name') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="nid_number" class="ui-lbl">{{ __('kyc.nid_number') }}</label>
                        <input id="nid_number" name="nid_number" type="text" inputmode="numeric" required autocomplete="off" class="{{ $field }}" placeholder="{{ __('kyc.nid_placeholder') }}">
                        @error('nid_number') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="birth_date" class="ui-lbl">{{ __('kyc.birth_date') }}</label>
                        <input id="birth_date" name="birth_date" type="date" required max="{{ now()->subYears(18)->toDateString() }}" value="{{ old('birth_date') }}" class="{{ $field }}">
                        @error('birth_date') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="phone" class="ui-lbl">{{ __('kyc.phone') }}</label>
                        <input id="phone" name="phone" type="tel" inputmode="numeric" required autocomplete="tel" value="{{ old('phone', $user->phone) }}" class="{{ $field }}" placeholder="01XXXXXXXXX">
                        @error('phone') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach (['nid_front' => 'photo_front', 'nid_back' => 'photo_back', 'selfie' => 'photo_selfie'] as $name => $key)
                        <div x-data="{ file: '', url: '' }">
                            <span class="ui-lbl">{{ __('kyc.'.$key) }}</span>
                            <div class="ui-drop mt-1" :class="url ? 'has-file' : ''">
                                <input id="{{ $name }}" name="{{ $name }}" type="file" accept="image/*" @if ($name === 'selfie') capture="user" @endif required class="ui-file"
                                       aria-label="{{ __('kyc.'.$key) }}"
                                       @change="shrink($event); var f = $event.target.files[0]; file = f ? f.name : ''; url = f ? URL.createObjectURL(f) : ''">
                                <img x-show="url" x-cloak :src="url" alt="" class="ui-drop-img">
                                <span class="ui-drop-body">
                                    <x-sd-icon :name="$name === 'selfie' ? 'user' : 'doc'" :size="22" />
                                    <span class="ui-drop-t" x-text="file || @js(__('kyc.choose'))"></span>
                                </span>
                            </div>
                            <p class="ui-hint">{{ $name === 'selfie' ? __('kyc.selfie_help') : __('kyc.photo_help') }}</p>
                            @error($name) <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                        </div>
                    @endforeach
                </div>

                <div>
                    <label class="flex items-start gap-3">
                        <input type="checkbox" name="confirm" value="1" required @checked(old('confirm')) class="mt-1 size-4 accent-[var(--brand)]">
                        <span class="text-sm">{{ __('kyc.confirm') }}</span>
                    </label>
                    @error('confirm') <p role="alert" class="mt-1 text-sm text-red-700 dark:text-red-300">{{ $message }}</p> @enderror
                </div>

                <p class="ui-hint" style="margin-top: 0">🔒 {{ $keep > 0 ? __('kyc.privacy_text', ['days' => $keep]) : __('kyc.privacy_text_keep') }}</p>

                <button type="submit" class="sd-btn sd-btn-primary" :disabled="busy">{{ $status === 'rejected' ? __('kyc.resend') : __('kyc.send') }}</button>
            </form>

            <script>
                // Phone photos are big. Shrink each one to at most 1600px before sending, so the upload is quick and small.
                function kycForm() {
                    return {
                        busy: false,
                        shrink(e) {
                            var input = e.target, file = input.files && input.files[0];
                            if (!file || !/^image\/(jpeg|png|webp)$/.test(file.type) || !window.DataTransfer) { return; }
                            var img = new Image(), url = URL.createObjectURL(file);
                            img.onload = function () {
                                var max = 1600, k = Math.min(1, max / Math.max(img.width, img.height));
                                var c = document.createElement('canvas');
                                c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
                                c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                                c.toBlob(function (blob) {
                                    URL.revokeObjectURL(url);
                                    if (!blob || blob.size >= file.size) { return; }
                                    var dt = new DataTransfer();
                                    dt.items.add(new File([blob], 'photo.jpg', { type: 'image/jpeg' }));
                                    input.files = dt.files;
                                }, 'image/jpeg', 0.85);
                            };
                            img.onerror = function () { URL.revokeObjectURL(url); };
                            img.src = url;
                        }
                    };
                }
            </script>
        @endif
    </div></section>
</x-layouts.app>
