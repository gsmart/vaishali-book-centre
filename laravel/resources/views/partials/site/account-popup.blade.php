{{-- The theme's newsletter popup (html/index.html), reused for login and registration.
     It unfolds from the account button at the top right. Behaviour: public/js/site.js --}}
<div class="vbc-account-shadow" data-account-close></div>
<div class="vbc-account" id="account-popup" role="dialog" aria-modal="true" aria-label="{{ auth()->check() ? 'My account' : 'Log in or register' }}" tabindex="-1">
    <button type="button" class="vbc-account-close" data-account-close aria-label="Close"></button>
    <div class="vbc-account-img" style="background-image: url('{{ asset('theme/media/banner/jewellery-1.webp') }}')"></div>
    <div class="vbc-account-body">
        @auth
            <div class="vbc-account-title">Hello,<br>{{ auth()->user()->name }}</div>
            <p class="vbc-account-sub">You are logged in.</p>
            <a class="vbc-account-submit" href="{{ route('dashboard') }}">Dashboard</a>
            <a class="vbc-account-submit is-light" href="{{ route('profile.edit') }}">My profile</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="vbc-account-link">Log out</button>
            </form>
        @else
            @php $registrable = App\Enums\Role::selfRegistrable(); @endphp
            <form method="POST" action="{{ route('login') }}" data-account-panel="login">
                @csrf
                <div class="vbc-account-title">Welcome<br>back</div>
                <p class="vbc-account-sub">Log in to your account.</p>
                <p class="vbc-account-error" role="alert" hidden></p>
                <input type="email" name="email" placeholder="Email" aria-label="Email" autocomplete="username" required>
                <input type="password" name="password" placeholder="Password" aria-label="Password" autocomplete="current-password" required>
                <div class="vbc-account-row">
                    <label><input type="checkbox" name="remember" value="1"> Remember me</label>
                    <a href="{{ route('password.request') }}">Forgot password?</a>
                </div>
                <button type="submit" class="vbc-account-submit">Log in</button>
                @if ($registrable)<a class="vbc-account-link" href="{{ route('register') }}" data-account-open="register">New here? Register</a>@endif
            </form>

            @if ($registrable)
            <form method="POST" action="{{ route('register') }}" data-account-panel="register" hidden>
                @csrf
                <div class="vbc-account-title">Create an account</div>
                <p class="vbc-account-error" role="alert" hidden></p>
                <input type="text" name="name" placeholder="Name" aria-label="Name" autocomplete="name" maxlength="255" required>
                <input type="email" name="email" placeholder="Email" aria-label="Email" autocomplete="username" required>
                <div class="vbc-account-roles">
                    @foreach ($registrable as $option)
                        <label><input type="radio" name="role" value="{{ $option->value }}" @checked($loop->first)><span>{{ $option->label() }}</span></label>
                    @endforeach
                </div>
                <input type="password" name="password" placeholder="Password (8 or more characters)" aria-label="Password" autocomplete="new-password" minlength="8" required>
                <input type="password" name="password_confirmation" placeholder="Repeat password" aria-label="Repeat password" autocomplete="new-password" minlength="8" required>
                <button type="submit" class="vbc-account-submit">Register</button>
                <a class="vbc-account-link" href="{{ route('login') }}" data-account-open="login">Already registered? Log in</a>
            </form>
            @endif
        @endauth
    </div>
</div>
