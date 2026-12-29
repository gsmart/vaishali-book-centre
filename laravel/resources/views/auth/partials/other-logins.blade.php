<p class="mt-6 pt-4 border-t border-gray-200 text-sm text-gray-600 text-center">
    Not you?
    @foreach (App\Enums\LoginArea::cases() as $other)
        @continue($other === $area)
        <a class="underline hover:text-gray-900 inline-block py-1 px-1" href="{{ route($other->routeName()) }}">{{ $other->label() }}</a>
    @endforeach
</p>
