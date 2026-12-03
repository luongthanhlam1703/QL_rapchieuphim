<div class="profile-private-field">
    <input id="{{ $field }}" name="{{ $field }}" type="password" value="{{ $value }}"
           data-visible-type="{{ $type }}" autocomplete="off" readonly @required($type === 'email')>
    <button class="profile-eye" type="button" data-private-toggle aria-controls="{{ $field }}"
            aria-label="Hiện {{ $label }}" aria-pressed="false">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 12s3.6-6 10-6 10 6 10 6-3.6 6-10 6-10-6-10-6Z"/>
            <circle cx="12" cy="12" r="2.5"/>
            <path class="profile-eye-slash" d="m4 4 16 16"/>
        </svg>
    </button>
</div>
