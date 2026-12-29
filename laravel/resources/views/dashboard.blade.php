@php
    $user = auth()->user();
    $role = $user->role;
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Dashboard') }}
            <span class="ms-2 text-sm font-normal text-gray-500">{{ $role->label() }}</span>
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @if ($profile = $user->designerProfile)
                <a href="{{ route('admin.designers.show', $profile) }}" class="block sm:col-span-2 bg-white shadow-sm sm:rounded-lg p-6 hover:ring-2 hover:ring-indigo-200">
                    <div class="flex items-center gap-2 text-sm text-gray-500">My profile @include('admin.partials.status-badge', ['status' => $profile->status])</div>
                    <div class="mt-2 text-gray-800">
                        {{ match ($profile->status) {
                            App\Enums\ProfileStatus::Draft => $profile->missing() ? 'Fill in your profile and add photos of your work.' : 'Your profile is ready. Send it for approval.',
                            App\Enums\ProfileStatus::Waiting => 'We are looking at your profile. You can already prepare designs.',
                            App\Enums\ProfileStatus::Changes => 'Please make the changes we asked for and send it again.',
                            App\Enums\ProfileStatus::Approved => 'You can send designs for review.',
                            App\Enums\ProfileStatus::Rejected => 'We could not accept your profile. Open it to read why.',
                        } }}
                    </div>
                </a>
            @elseif ($user->hasPermission(App\Enums\Permission::Designs))
                <a href="{{ route('admin.designers.index', ['status' => 'waiting']) }}" class="block bg-white shadow-sm sm:rounded-lg p-6 hover:ring-2 hover:ring-indigo-200">
                    <div class="text-sm text-gray-500">Designers waiting</div>
                    <div class="mt-1 text-3xl font-semibold">{{ App\Models\DesignerProfile::where('status', 'waiting')->count() }}</div>
                </a>
            @endif
            @if ($user->can('create', App\Models\DesignRequest::class))
                <a href="{{ route('admin.requests.index', ['unseen' => 1]) }}" class="block bg-white shadow-sm sm:rounded-lg p-6 hover:ring-2 hover:ring-indigo-200">
                    <div class="text-sm text-gray-500">Design requests with new activity</div>
                    <div class="mt-1 text-3xl font-semibold">{{ App\Models\DesignRequest::unseen()->count() }}</div>
                    <div class="mt-1 text-sm text-gray-500">{{ App\Models\DesignRequest::whereNotIn('status', ['delivered', 'cancelled'])->count() }} open</div>
                </a>
            @elseif ($profile)
                <a href="{{ route('admin.requests.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-6 hover:ring-2 hover:ring-indigo-200">
                    <div class="text-sm text-gray-500">My jobs to work on</div>
                    <div class="mt-1 text-3xl font-semibold">{{ $profile->jobs()->whereIn('status', ['designing', 'approved'])->count() }}</div>
                    <div class="mt-1 text-sm text-gray-500">{{ $profile->jobs()->count() }} in total</div>
                </a>
            @endif
            @can('viewAny', App\Models\Design::class)
                @php
                    $designs = App\Models\Design::query()->when(! $user->hasPermission(App\Enums\Permission::Designs), fn ($q) => $q->ownedBy($user));
                @endphp
                <a href="{{ route('admin.designs.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-6 hover:ring-2 hover:ring-indigo-200">
                    <div class="text-sm text-gray-500">{{ $user->hasPermission(App\Enums\Permission::Designs) ? 'Designs' : 'My designs' }}</div>
                    <div class="mt-1 text-3xl font-semibold">{{ (clone $designs)->count() }}</div>
                    <div class="mt-1 text-sm text-amber-700">{{ (clone $designs)->where('status', 'submitted')->count() }} waiting for review</div>
                </a>
            @endcan
            @can('viewAny', App\Models\Catalogue::class)
                <a href="{{ route('admin.catalogues.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-6 hover:ring-2 hover:ring-indigo-200">
                    <div class="text-sm text-gray-500">Catalogue</div>
                    <div class="mt-1 text-3xl font-semibold">{{ App\Models\Catalogue::count() }}</div>
                    <div class="mt-1 text-sm text-gray-500">{{ App\Models\Catalogue::published()->count() }} shown on the site</div>
                </a>
            @endcan
            @if ($user->hasPermission(App\Enums\Permission::Website))
                <a href="{{ route('admin.reviews.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-6 hover:ring-2 hover:ring-indigo-200">
                    <div class="text-sm text-gray-500">Reviews waiting</div>
                    <div class="mt-1 text-3xl font-semibold">{{ App\Models\Review::whereNull('approved_at')->count() }}</div>
                    <div class="mt-1 text-sm text-gray-500">{{ App\Models\Review::count() }} in total</div>
                </a>
            @endif
            @can('viewAny', App\Models\Box::class)
                <a href="{{ route('admin.boxes.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-6 hover:ring-2 hover:ring-indigo-200">
                    <div class="text-sm text-gray-500">Boxes</div>
                    <div class="mt-1 text-3xl font-semibold">{{ App\Models\Box::count() }}</div>
                    <div class="mt-1 text-sm text-gray-500">{{ App\Models\Box::active()->count() }} shown on the site</div>
                </a>
            @endcan
            @can('viewAny', App\Models\Enquiry::class)
                <a href="{{ route('admin.enquiries.index', ['status' => 'new']) }}" class="block bg-white shadow-sm sm:rounded-lg p-6 hover:ring-2 hover:ring-indigo-200">
                    <div class="text-sm text-gray-500">New enquiries</div>
                    <div class="mt-1 text-3xl font-semibold">{{ App\Models\Enquiry::where('status', 'new')->count() }}</div>
                    <div class="mt-1 text-sm text-gray-500">{{ App\Models\Enquiry::count() }} in total</div>
                </a>
            @endcan
            @can('viewAny', App\Models\Category::class)
                <a href="{{ route('admin.categories.index') }}" class="block bg-white shadow-sm sm:rounded-lg p-6 hover:ring-2 hover:ring-indigo-200">
                    <div class="text-sm text-gray-500">Categories</div>
                    <div class="mt-1 text-3xl font-semibold">{{ App\Models\Category::count() }}</div>
                </a>
            @endcan

            @if ($user->isAdmin())
                <a href="{{ route('admin.outbox.index', ['status' => 'waiting']) }}" class="block bg-white shadow-sm sm:rounded-lg p-6 hover:ring-2 hover:ring-indigo-200">
                    <div class="text-sm text-gray-500">Emails not sent</div>
                    <div class="mt-1 text-3xl font-semibold">{{ App\Models\OutboxMessage::where('status', '!=', 'sent')->count() }}</div>
                </a>
            @endif

            @if ($role === App\Enums\Role::Jeweller)
                <div class="sm:col-span-2 lg:col-span-4 bg-white shadow-sm sm:rounded-lg p-6 text-gray-700">
                    <p>Welcome, {{ $user->name }}. Your purchases, downloads and membership will appear here.</p>
                    {{-- TODO(commerce): purchases, download history and membership for jewellers. --}}
                    @foreach ($user->designRequests()->latest('id')->get() as $designRequest)
                        <p class="mt-3 flex flex-wrap items-center gap-3"><a class="text-indigo-600 underline" href="{{ $designRequest->trackingUrl() }}">Design request {{ $designRequest->code() }}</a> @include('admin.partials.status-badge', ['status' => $designRequest->status])</p>
                    @endforeach
                    <p class="mt-3"><a class="text-indigo-600 underline" href="{{ route('boxes.index') }}">Browse jewellery boxes</a></p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
