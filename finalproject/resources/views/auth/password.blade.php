<div>
    <label for="{{ $field }}">{{ $label }}</label>
    <div class="auth-password auth-field"><i data-lucide="lock-keyhole"></i>
        <input id="{{ $field }}" name="{{ $field }}" type="password" dir="ltr"
            autocomplete="{{ $newPassword ? 'new-password' : 'current-password' }}" @if($newPassword) minlength="8" @endif required>
        <button type="button" id="{{ $field === 'password' ? 'show-password' : 'show-password-confirmation' }}"
            aria-controls="{{ $field }}" aria-label="{{ $en ? 'Show' : 'إظهار' }} {{ $label }}" aria-pressed="false">
            <i data-lucide="eye"></i><i data-lucide="eye-off"></i>
        </button>
    </div>
</div>
