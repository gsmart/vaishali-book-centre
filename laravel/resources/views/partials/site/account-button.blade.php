{{-- Top right of the header. Opens partials/site/account-popup; without JavaScript it is a normal link. --}}
<a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="vbc-account-button" data-account-open="login" aria-haspopup="dialog">
    <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-7 8-7s8 2.6 8 7"/></svg>
    <span class="vbc-account-label">{{ auth()->check() ? 'My account' : 'Log in or register' }}</span>
</a>
