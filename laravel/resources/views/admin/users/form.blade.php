@php
    $isSelf = $user->is(auth()->user());
    $link = session('password_link');
    $role = old('role', $user->role->value);
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $user->exists ? $user->name : 'Add account' }}</h2>
    </x-slot>

    <div class="py-8">
        <div @class(['max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6'])>
            @if ($link)
                @php $message = "Hello {$user->name}, choose a password for your Vaishali Book Centre account here: {$link} The link works once and expires in 3 days."; @endphp
                <section class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm" x-data="{ copied: false }">
                    <h3 class="font-semibold text-amber-900">Password link for {{ $user->name }}</h3>
                    <p class="mt-1 text-amber-900">Send it only to them. It works once, expires in 3 days and is shown here only now.</p>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <input x-ref="link" readonly value="{{ $link }}" aria-label="Password link" @focus="$el.select()" class="min-w-0 flex-1 border-gray-300 rounded-md shadow-sm text-sm">
                        <x-secondary-button @click="$refs.link.select(); navigator.clipboard.writeText($refs.link.value).then(() => copied = true)"><span x-text="copied ? 'Copied' : 'Copy'">Copy</span></x-secondary-button>
                        <a href="{{ App\Support\WhatsApp::url($user->phone, $message) }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center px-4 py-2 bg-green-700 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-green-800">WhatsApp</a>
                    </div>
                </section>
            @endif

            <div class="grid gap-6 lg:grid-cols-3">
                <form method="POST" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" x-data="{ role: @js($role) }" class="lg:col-span-2 bg-white shadow-sm rounded-lg p-6 space-y-5">
                    @csrf
                    @if ($user->exists) @method('PUT') @endif

                    <div>
                        <x-input-label for="name" value="Name" />
                        <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $user->name)" required />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <x-input-label for="email" value="Email (used to log in)" />
                            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required />
                            <x-input-error :messages="$errors->get('email')" class="mt-2" />
                        </div>
                        <div>
                            <x-input-label for="phone" value="Phone (for WhatsApp)" />
                            <x-text-input id="phone" name="phone" type="tel" class="mt-1 block w-full" :value="old('phone', $user->phone)" />
                            <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                        </div>
                    </div>

                    @unless ($isSelf)
                        <div>
                            <x-input-label for="role" value="Kind of account" />
                            <select id="role" name="role" x-model="role" class="mt-1 block w-full sm:w-1/2 border-gray-300 rounded-md shadow-sm">
                                @foreach ($roles as $option)
                                    <option value="{{ $option->value }}" @selected($role === $option->value)>{{ $option->label() }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('role')" class="mt-2" />
                            <p x-show="role === 'admin'" x-cloak class="mt-2 text-sm text-amber-800">An owner can do everything, including managing the team.</p>
                        </div>
                        @if (in_array(App\Enums\Role::Staff, $roles, true))
                            <fieldset x-show="role === 'staff'" x-cloak>
                                <legend class="text-sm font-medium text-gray-700">What can they manage?</legend>
                                <div class="mt-2 grid sm:grid-cols-2 gap-2">
                                    @foreach (App\Enums\Permission::cases() as $permission)
                                        <label class="flex items-center gap-2 text-sm">
                                            <input type="checkbox" name="permissions[]" value="{{ $permission->value }}" class="rounded border-gray-300"
                                                @checked(in_array($permission->value, old('permissions', $user->permissions?->map->value->all() ?? []), true))>
                                            {{ $permission->label() }}
                                        </label>
                                    @endforeach
                                </div>
                                <x-input-error :messages="$errors->get('permissions.*')" class="mt-2" />
                            </fieldset>
                        @endif
                    @endunless

                    @if ($user->exists)
                        <div>
                            <x-input-label for="note" value="Reason for the change (optional, kept in the activity log)" />
                            <x-text-input id="note" name="note" class="mt-1 block w-full" :value="old('note')" maxlength="1000" />
                        </div>
                    @else
                        <p class="text-sm text-gray-600">You do not set a password. After saving you get a link they can use to choose one.</p>
                    @endif
                    <x-primary-button>{{ $user->exists ? 'Save' : 'Create account' }}</x-primary-button>
                </form>

                @if ($user->exists)
                    <div class="space-y-6 text-sm">
                        <section class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                            @if ($user->designerProfile && auth()->user()->can('view', $user->designerProfile))
                                <a class="block text-indigo-600 hover:underline" href="{{ route('admin.designers.show', $user->designerProfile) }}">Designer profile: {{ $user->designerProfile->status->label() }}</a>
                            @endif
                            <dl class="space-y-2">
                                <div class="flex justify-between"><dt class="text-gray-500">Status</dt><dd>@include('admin.partials.status-badge', ['status' => $user->status])</dd></div>
                                <div class="flex justify-between"><dt class="text-gray-500">Created</dt><dd>{{ $user->created_at->local('d M Y') }}{{ $user->creator ? ' by '.$user->creator->name : '' }}</dd></div>
                                <div class="flex justify-between"><dt class="text-gray-500">Last login</dt><dd>{{ $user->last_login_at?->local() ?? 'Never' }}</dd></div>
                            </dl>
                            <form method="POST" action="{{ route('admin.users.link', $user) }}">
                                @csrf
                                <x-secondary-button type="submit">Make password link</x-secondary-button>
                                <p class="mt-2 text-gray-500">For someone who cannot log in or register.</p>
                            </form>
                        </section>

                        @can('suspend', $user)
                            <form method="POST" action="{{ route('admin.users.status', $user) }}" class="bg-white shadow-sm rounded-lg p-6 space-y-3">
                                @csrf @method('PUT')
                                <input type="hidden" name="status" value="{{ $user->isSuspended() ? 'active' : 'suspended' }}">
                                <x-input-label for="status-note" value="Reason (optional)" />
                                <x-text-input id="status-note" name="note" class="block w-full" maxlength="1000" />
                                @if ($user->isSuspended())
                                    <x-secondary-button type="submit">Reactivate account</x-secondary-button>
                                @else
                                    <x-danger-button>Suspend account</x-danger-button>
                                    <p class="text-gray-500">They are logged out and cannot log in. Nothing is deleted.</p>
                                @endif
                            </form>
                        @endcan
                    </div>
                @endif
            </div>

            @if ($user->exists && $activities->isNotEmpty())
                <section>
                    <h3 class="mb-2 font-semibold text-gray-800">History</h3>
                    @include('admin.activity.table')
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
