@php
    use App\Enums\DealState;
    $isBuyer = $myRole === 'buyer';
    $isSeller = $myRole === 'seller';
    $box = 'dr-body';
    $quiet = 'dr-body text-sm';
    $lastFix = $deal->events->where('event', 'fix_requested')->last();
    $fixesLeft = max(0, $deal->max_revisions - $deal->revisions_used);
@endphp

@switch($state)
    @case(DealState::Invite)
        @if ($expired)
            <div class="{{ $quiet }}">{{ __('room.invite_expired') }}</div>
        @elseif ($deal->isOpenInviteFor(auth()->user()))
            <div class="{{ $box }}">
                <h2 class="text-lg font-semibold">{{ __('room.invite_title', ['name' => $deal->creator->username]) }}</h2>
                <p class="mt-1 text-sm">{{ __('room.invite_you_will_be', ['role' => __('room.'.($deal->buyer_id ? 'seller' : 'buyer'))]) }}</p>
                <p class="mt-1 text-sm text-muted">{{ __('room.invite_lock_note') }}</p>
                <div class="mt-4 flex flex-wrap gap-3">
                    <x-deals.action :deal="$deal" action="accept" :label="__('room.accept')"></x-deals.action>
                    <x-deals.action :deal="$deal" action="decline" :label="__('room.decline')" tone="neutral" :confirm="__('room.confirm_decline')"></x-deals.action>
                </div>
            </div>
        @elseif ($deal->creator_id === auth()->id())
            <div class="{{ $box }}" x-data="{ copied: false }">
                @if ($deal->invitee)
                    <h2 class="text-lg font-semibold">{{ __('room.invite_sent_to', ['name' => $deal->invitee->name.' (@'.$deal->invitee->username.')']) }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('room.invite_waiting', ['date' => $fmt($deal->invite_expires_at)]) }}</p>
                    <p class="mt-3 text-sm">{{ __('room.invite_only_note', ['name' => '@'.$deal->invitee->username]) }}</p>
                @else
                    <h2 class="text-lg font-semibold">{{ __('room.share_title') }}</h2>
                    <p class="mt-1 text-sm text-muted">{{ __('room.share_help', ['date' => $fmt($deal->invite_expires_at)]) }}</p>
                @endif
                <div class="mt-3 flex flex-col gap-2 sm:flex-row">
                    <input id="invite_link" type="text" readonly value="{{ $link }}" onfocus="this.select()" class="{{ $field }} sm:flex-1" aria-label="{{ __('room.share_title') }}">
                    <button type="button" class="sd-btn sd-btn-primary sd-btn-sm"
                            @click="navigator.clipboard?.writeText(@js($link)).then(() => { copied = true; setTimeout(() => copied = false, 2000) }).catch(() => document.getElementById('invite_link').select())"
                            x-text="copied ? @js(__('room.copied')) : @js(__('room.copy'))">{{ __('room.copy') }}</button>
                </div>
                <div class="mt-4 flex flex-wrap gap-3">
                    <a href="{{ route('deals.edit', $deal->code) }}" class="sd-btn sd-btn-ghost sd-btn-sm">{{ __('room.edit_deal') }}</a>
                    <x-deals.action :deal="$deal" action="cancel-invite" :label="__('room.cancel_invite')" tone="danger" :confirm="__('room.confirm_cancel')"></x-deals.action>
                </div>
            </div>
        @endif
        @break

    @case(DealState::Pay)
        @if ($isBuyer)
            <div class="{{ $box }}">
                <h2 class="text-lg font-semibold">{!! __('room.pay_title', ['amount' => '<span class="text-2xl font-bold text-red-600 dark:text-red-400">৳'.number_format($deal->buyerPayAmount()).'</span>']) !!}</h2>
                <p class="mt-1 text-sm">{{ __('room.pay_help') }}</p>
                @if (! $adminNumbers)
                    <p class="mt-3 rounded-lg bg-accent-soft p-3 text-sm">{{ __('room.pay_no_number') }}</p>
                @endif
                @if ($payment && $payment->status === 'rejected')
                    <p class="mt-3 rounded-lg bg-red-100 p-3 text-sm text-red-900 dark:bg-red-950 dark:text-red-100">{{ __('room.pay_rejected', ['note' => $payment->note]) }}</p>
                @endif
                @php
                    $methods = $adminNumbers ? array_keys($adminNumbers) : config('safedeal.payout_methods');
                    $chosen = in_array(old('method'), $methods, true) ? old('method') : $methods[0];
                @endphp
                <div class="mt-4">
                    <x-deals.action :deal="$deal" action="payment" :label="__('room.pay_submit')">
                        <div class="grid gap-3 sm:grid-cols-2" x-data="{ method: @js($chosen), copied: false }">
                            <div>
                                <label for="method" class="text-sm font-medium">{{ __('room.pay_method') }}</label>
                                <select id="method" name="method" required class="{{ $field }}" x-model="method" @change="copied = false">
                                    @foreach ($methods as $m)
                                        <option value="{{ $m }}" @selected($chosen === $m)>{{ __('account.methods.'.$m) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            {{-- The number of the chosen method, with a copy button --}}
                            @foreach ($adminNumbers as $m => $account)
                                <div x-show="method === '{{ $m }}'" @if ($m !== $chosen) x-cloak @endif>
                                    <p class="text-sm font-medium">{{ __('room.pay_number', ['type' => __('settings.type_'.$account['type'])]) }}</p>
                                    <div class="mt-1 flex items-center gap-3 rounded-lg border border-brand bg-surface px-3 py-2">
                                        <x-pay-icon :method="$m" />
                                        <span class="min-w-0 flex-1 font-mono text-lg font-bold">{{ $account['number'] }}</span>
                                        <button type="button" class="shrink-0 rounded-md p-1.5 text-brand hover:bg-brand-soft" aria-label="{{ __('room.copy') }}" title="{{ __('room.copy') }}"
                                                @click="navigator.clipboard?.writeText(@js($account['number'])).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                                            <span x-show="! copied"><x-sd-icon name="copy" :size="20" /></span>
                                            <span x-show="copied" x-cloak><x-sd-icon name="check" :size="20" /></span>
                                        </button>
                                    </div>
                                    <p class="mt-1 text-xs font-semibold text-red-700 dark:text-red-300">{{ __('room.pay_how_'.$account['type']) }}</p>
                                </div>
                            @endforeach
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <label for="from_number" class="text-sm font-medium">{{ __('room.pay_from') }}</label>
                                <input id="from_number" name="from_number" type="tel" inputmode="numeric" required value="{{ old('from_number', auth()->user()->payout_number) }}" class="{{ $field }}" placeholder="01XXXXXXXXX">
                            </div>
                            <div>
                                <label for="trx_id" class="text-sm font-medium">TrxID</label>
                                <input id="trx_id" name="trx_id" type="text" required value="{{ old('trx_id') }}" autocomplete="off" class="{{ $field }} font-mono uppercase" placeholder="8N7A6D5EE7">
                            </div>
                        </div>
                        <p class="text-xs text-muted">{{ __('room.pay_trx_help') }}</p>
                    </x-deals.action>
                </div>
            </div>
        @elseif ($isSeller)
            <div class="{{ $quiet }}">{{ __('room.wait_buyer_pay') }}</div>
        @endif
        @break

    @case(DealState::Verify)
        @if ($isAdmin)
            <div class="{{ $box }}">
                <h2 class="text-lg font-semibold">{{ __('room.verify_title') }}</h2>
                @if ($payment)
                    <dl class="mt-2 grid grid-cols-2 gap-2 text-sm sm:grid-cols-4">
                        <div><dt class="text-muted">{{ __('room.pay_method') }}</dt><dd class="font-semibold">{{ __('account.methods.'.$payment->method) }}</dd></div>
                        <div><dt class="text-muted">{{ __('room.pay_from') }}</dt><dd class="font-mono font-semibold">{{ $payment->from_number }}</dd></div>
                        <div><dt class="text-muted">TrxID</dt><dd class="break-all font-mono font-semibold">{{ $payment->trx_id }}</dd></div>
                        <div><dt class="text-muted">{{ __('room.buyer_pays') }}</dt><dd class="font-semibold">৳{{ number_format($deal->buyerPayAmount()) }}</dd></div>
                    </dl>
                @endif
                <p class="mt-2 text-sm text-muted">{{ __('room.verify_help') }}</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <x-deals.action :deal="$deal" action="confirm-payment" :label="__('room.verify_ok')" :confirm="__('room.confirm_money_arrived')"></x-deals.action>
                    <x-deals.action :deal="$deal" action="reject-payment" :label="__('room.verify_reject')" tone="danger">
                        <label for="rej_note" class="text-sm font-medium">{{ __('room.note') }}</label>
                        <input id="rej_note" name="note" type="text" required maxlength="1000" class="{{ $field }}" placeholder="{{ __('room.verify_reject_placeholder') }}">
                    </x-deals.action>
                </div>
            </div>
        @elseif ($myRole)
            <div class="{{ $quiet }}">
                {{ $isBuyer ? __('room.wait_verify_buyer') : __('room.wait_verify_seller') }}
                @if ($isBuyer && $payment) <span class="mt-1 block font-mono">TrxID: {{ $payment->trx_id }}</span> @endif
            </div>
        @endif
        @break

    @case(DealState::Deliver)
    @case(DealState::Redo)
        @if ($isSeller)
            <div class="{{ $box }}">
                <h2 class="text-lg font-semibold">{{ $state === DealState::Redo ? __('room.redo_title') : __('room.deliver_title') }}</h2>
                @if ($state === DealState::Redo && $lastFix?->note)
                    <p class="mt-2 rounded-lg bg-bg p-3 text-sm"><span class="font-semibold">{{ __('room.buyer_asked') }}:</span> {{ $lastFix->note }}</p>
                @endif
                <p class="mt-1 text-sm text-muted">{{ __('room.deliver_help') }}</p>
                <div class="mt-4">
                    <x-deals.action :deal="$deal" action="deliver" :label="__('room.deliver_send')">
                        <label for="del_body" class="text-sm font-medium">{{ __('room.deliver_body') }}</label>
                        <textarea id="del_body" name="body" rows="4" maxlength="5000" required class="{{ $field }}">{{ old('body') }}</textarea>
                    </x-deals.action>
                </div>
                <div class="mt-5 grid gap-4 border-t border-line pt-4 sm:grid-cols-2">
                    <x-deals.action :deal="$deal" action="cannot-deliver" :label="__('room.cannot_deliver')" tone="danger" :confirm="__('room.confirm_cannot_deliver')">
                        <p class="text-sm text-muted">{{ __('room.cannot_deliver_help') }}</p>
                    </x-deals.action>
                    @if ($state === DealState::Redo)
                        <x-deals.action :deal="$deal" action="call-admin" :label="__('room.call_admin')" tone="neutral">
                            <label for="seller_call" class="text-sm font-medium">{{ __('room.reason') }}</label>
                            <input id="seller_call" name="reason" type="text" required maxlength="1000" class="{{ $field }}">
                        </x-deals.action>
                    @endif
                </div>
            </div>
        @elseif ($isBuyer)
            <div class="{{ $quiet }}">
                {{ $state === DealState::Redo ? __('room.wait_redo_buyer') : __('room.wait_deliver_buyer') }}
                <div class="mt-3 flex flex-wrap gap-3">
                    @if ($state === DealState::Deliver && $deal->isOverdue())
                        <x-deals.action :deal="$deal" action="refund-request" :label="__('room.refund_request')" tone="danger" :confirm="__('room.confirm_refund_request')">
                            <p class="text-sm">{{ __('room.refund_request_help') }}</p>
                        </x-deals.action>
                    @endif
                    @if ($state === DealState::Redo)
                        <x-deals.action :deal="$deal" action="call-admin" :label="__('room.call_admin')" tone="neutral">
                            <label for="buyer_call" class="text-sm font-medium">{{ __('room.reason') }}</label>
                            <input id="buyer_call" name="reason" type="text" required maxlength="1000" class="{{ $field }}">
                        </x-deals.action>
                    @endif
                </div>
            </div>
        @endif
        @break

    @case(DealState::Check)
        @if ($isBuyer)
            <div class="{{ $box }}">
                <h2 class="text-lg font-semibold">{{ __('room.check_title') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('room.check_help') }}</p>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <x-deals.action :deal="$deal" action="received" :label="__('room.received')" :confirm="__('room.confirm_received')">
                        <p class="text-sm">{{ __('room.received_help') }}</p>
                    </x-deals.action>
                    @if ($fixesLeft > 0)
                        <x-deals.action :deal="$deal" action="fix" :label="__('room.fix_request')" tone="neutral">
                            <label for="fix_reason" class="text-sm font-medium">{{ __('room.fix_what', ['n' => $fixesLeft]) }}</label>
                            <textarea id="fix_reason" name="reason" rows="3" maxlength="1000" required class="{{ $field }}"></textarea>
                        </x-deals.action>
                    @else
                        <p class="text-sm text-muted">{{ __('room.no_fixes_left') }}</p>
                    @endif
                </div>
                <div class="mt-5 border-t border-line pt-4">
                    <x-deals.action :deal="$deal" action="call-admin" :label="__('room.call_admin')" tone="danger">
                        <label for="buyer_dispute" class="text-sm font-medium">{{ __('room.dispute_why') }}</label>
                        <input id="buyer_dispute" name="reason" type="text" required maxlength="1000" class="{{ $field }}">
                    </x-deals.action>
                </div>
            </div>
        @elseif ($isSeller)
            <div class="{{ $quiet }}">{{ __('room.wait_check_seller') }}</div>
        @elseif ($isAdmin && $deal->isOverdue())
            <div class="{{ $box }}">
                <h2 class="text-lg font-semibold">{{ __('room.release_title') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('room.release_help') }}</p>
                <div class="mt-3">
                    <x-deals.action :deal="$deal" action="release" :label="__('room.release')" :confirm="__('room.confirm_release')"></x-deals.action>
                </div>
            </div>
        @endif
        @break

    @case(DealState::Dispute)
        @if ($isAdmin)
            <div class="{{ $box }}">
                <h2 class="text-lg font-semibold">{{ __('room.decide_title') }}</h2>
                <p class="mt-1 text-sm text-muted">{{ __('room.decide_help') }}</p>
                <div class="mt-4">
                    <x-deals.action :deal="$deal" action="decide" :label="__('room.decide_send')" :confirm="__('room.confirm_decide')">
                        <fieldset class="space-y-1">
                            @foreach (['seller', 'refund', 'redo'] as $d)
                                <label class="flex items-start gap-2 text-sm">
                                    <input type="radio" name="decision" value="{{ $d }}" required class="mt-1 size-4 accent-[var(--brand)]">
                                    <span>{{ __('room.decide_'.$d) }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                        <label for="decide_note" class="text-sm font-medium">{{ __('room.decide_note') }}</label>
                        <textarea id="decide_note" name="note" rows="3" maxlength="1000" required class="{{ $field }}"></textarea>
                    </x-deals.action>
                </div>
            </div>
        @elseif ($myRole)
            <div class="{{ $quiet }}">{{ __('room.wait_dispute') }}</div>
        @endif
        @break

    @case(DealState::Payout)
        @if ($isAdmin)
            @php $sel = $deal->seller; @endphp
            <div class="{{ $box }}">
                <h2 class="text-lg font-semibold">{{ __('room.payout_title') }}</h2>
                <dl class="mt-2 grid grid-cols-2 gap-2 text-sm sm:grid-cols-3">
                    <div><dt class="text-muted">{{ __('room.pay_method') }}</dt><dd class="font-semibold">{{ $sel->payout_method ? __('account.methods.'.$sel->payout_method) : '-' }}</dd></div>
                    <div><dt class="text-muted">{{ __('room.send_to') }}</dt><dd class="font-mono font-semibold">{{ $sel->payout_number ?: '-' }}</dd></div>
                    <div><dt class="text-muted">{{ __('room.send_amount') }}</dt><dd class="font-semibold">৳{{ number_format($deal->sellerPayoutAmount()) }}</dd></div>
                </dl>
                <p class="mt-2 text-sm text-muted">{{ __('room.payout_help') }}</p>
                <div class="mt-4">
                    <x-deals.action :deal="$deal" action="payout" :label="__('room.payout_done')" :confirm="__('room.confirm_payout')">
                        <label for="payout_trx" class="text-sm font-medium">{{ __('room.your_trx') }}</label>
                        <input id="payout_trx" name="trx_id" type="text" required autocomplete="off" class="{{ $field }} font-mono uppercase">
                    </x-deals.action>
                </div>
            </div>
        @elseif ($myRole)
            <div class="{{ $quiet }}">{{ __('room.wait_payout') }}</div>
        @endif
        @break

    @case(DealState::Refund)
        @if ($isAdmin)
            <div class="{{ $box }}">
                <h2 class="text-lg font-semibold">{{ __('room.refund_title') }}</h2>
                @if ($payment)
                    <dl class="mt-2 grid grid-cols-2 gap-2 text-sm sm:grid-cols-3">
                        <div><dt class="text-muted">{{ __('room.pay_method') }}</dt><dd class="font-semibold">{{ __('account.methods.'.$payment->method) }}</dd></div>
                        <div><dt class="text-muted">{{ __('room.send_to') }}</dt><dd class="font-mono font-semibold">{{ $payment->from_number }}</dd></div>
                        <div><dt class="text-muted">{{ __('room.send_amount') }}</dt><dd class="font-semibold">৳{{ number_format($deal->buyerPayAmount()) }}</dd></div>
                    </dl>
                @endif
                <p class="mt-2 text-sm text-muted">{{ __('room.refund_help') }}</p>
                <div class="mt-4">
                    <x-deals.action :deal="$deal" action="refund" :label="__('room.refund_done')" :confirm="__('room.confirm_refund')">
                        <label for="refund_trx" class="text-sm font-medium">{{ __('room.your_trx') }}</label>
                        <input id="refund_trx" name="trx_id" type="text" required autocomplete="off" class="{{ $field }} font-mono uppercase">
                    </x-deals.action>
                </div>
            </div>
        @elseif ($myRole)
            <div class="{{ $quiet }}">{{ __('room.wait_refund') }}</div>
        @endif
        @break

    @case(DealState::Done)
        <div class="{{ $quiet }}">{{ __('room.done_text') }}</div>
        @break

    @case(DealState::Refunded)
        <div class="{{ $quiet }}">{{ __('room.refunded_text') }}</div>
        @break

    @case(DealState::Cancelled)
        <div class="{{ $quiet }}">{{ __('room.cancelled_text') }}</div>
        @break
@endswitch
