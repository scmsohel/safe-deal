{{-- The site's own "are you sure?" box. Any form with data-confirm="question" opens it before it is sent (see app.js). --}}
<dialog id="sd-confirm" class="sd-confirm" aria-labelledby="sd-confirm-title" aria-describedby="sd-confirm-text">
    <span class="sd-confirm-icon" aria-hidden="true">?</span>
    <h2 id="sd-confirm-title">{{ __('common.confirm_title') }}</h2>
    <p id="sd-confirm-text"></p>
    <form method="dialog" class="sd-confirm-btns">
        <button value="no" class="sd-btn sd-btn-ghost" autofocus>{{ __('common.confirm_no') }}</button>
        <button value="yes" class="sd-btn sd-btn-primary" data-yes>{{ __('common.confirm_yes') }}</button>
    </form>
</dialog>
