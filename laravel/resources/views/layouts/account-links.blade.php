<a href="{{ route('home') }}" class="hover:text-gray-900">View site</a>
<a href="{{ route('profile.edit') }}" class="hover:text-gray-900">Profile</a>
<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button class="hover:text-gray-900">Log out</button>
</form>
