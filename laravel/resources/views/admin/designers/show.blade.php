@php
    $canReview = auth()->user()->can('review', $profile);
    $missing = $profile->missing();
    $changes = $profile->unpublishedChanges();
@endphp
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $canReview ? $profile->user->name : 'My profile' }}
                <span class="text-sm font-normal text-gray-500">{{ $profile->code() }}@if ($profile->is_demo), demo @endif</span>
            </h2>
            <div class="flex items-center gap-4 text-sm">
                @if ($profile->isPublished() && App\Enums\Feature::DesignersGallery->isOpen() && (! $profile->is_demo || $canReview))
                    <a href="{{ $profile->url() }}" class="text-indigo-600 hover:underline">View on site</a>
                @endif
                @can('update', $profile)
                    <a href="{{ route('admin.designers.edit', $profile) }}" class="inline-flex items-center px-4 py-2 bg-gray-800 rounded-md text-xs font-semibold text-white uppercase tracking-widest hover:bg-gray-700">Edit</a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($errors->any())
                <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
                </div>
            @endif

            <div class="grid gap-6 lg:grid-cols-3">
                <section class="lg:col-span-2 bg-white shadow-sm rounded-lg p-6 space-y-6">
                    <dl class="grid sm:grid-cols-2 gap-4 text-sm">
                        <div><dt class="text-gray-500">Shown as</dt><dd>{{ $profile->publicName() }}</dd></div>
                        <div><dt class="text-gray-500">Speciality</dt><dd>{{ $profile->specialisation ?: '-' }}</dd></div>
                        <div><dt class="text-gray-500">Experience</dt><dd>{{ $profile->experience_years !== null ? $profile->experience_years.' '.Str::plural('year', $profile->experience_years) : '-' }}</dd></div>
                        <div><dt class="text-gray-500">Price range</dt><dd>{{ $profile->priceRange() }}</dd></div>
                        <div><dt class="text-gray-500">Skills</dt><dd>{{ implode(', ', $profile->skillLabels()) ?: '-' }}</dd></div>
                        <div><dt class="text-gray-500">Styles</dt><dd>{{ implode(', ', $profile->styleLabels()) ?: '-' }}</dd></div>
                        <div><dt class="text-gray-500">Jewellery</dt><dd>{{ $categories->whereIn('id', $profile->jewellery_types ?? [])->pluck('name')->join(', ') ?: '-' }}</dd></div>
                        <div><dt class="text-gray-500">Kinds of work</dt><dd>{{ $profile->project_types ?: '-' }}</dd></div>
                    </dl>
                    <div class="text-sm"><h3 class="text-gray-500">About</h3><p class="mt-1 whitespace-pre-line">{{ $profile->about ?: '-' }}</p></div>
                    <div class="text-sm">
                        <h3 class="text-gray-500">Portfolio</h3>
                        <div class="mt-2 grid grid-cols-2 sm:grid-cols-3 gap-3">
                            @forelse ($profile->photoUrls() as $url)
                                <img src="{{ $url }}" alt="Portfolio photo {{ $loop->iteration }}" class="aspect-square w-full rounded object-cover">
                            @empty
                                <p class="col-span-full">No photos yet.</p>
                            @endforelse
                        </div>
                    </div>
                </section>

                <div class="space-y-6 text-sm">
                    <section class="bg-white shadow-sm rounded-lg p-6 space-y-3">
                        <div>@include('admin.partials.status-badge', ['status' => $profile->status])</div>
                        <p class="text-gray-700">
                            @if ($profile->isPublished())
                                {{ $changes ? 'Visitors still see the version approved before. Changed since then: '.implode(', ', $changes).'.' : 'This is what visitors see.' }}
                            @else
                                Not on the site.
                            @endif
                        </p>
                        @if ($profile->review_note)<p class="rounded bg-amber-50 p-3 text-amber-900">{{ $profile->review_note }}</p>@endif
                        @if ($missing)<p class="text-gray-700">Still missing: {{ implode(', ', $missing) }}.</p>@endif
                        @if ($canReview && $profile->consented_at)<p class="text-gray-500">Agreed to be shown: {{ $profile->consented_at->local() }}</p>@endif

                        @can('submit', $profile)
                            @unless ($missing)
                                <form method="POST" action="{{ route('admin.designers.submit', $profile) }}" class="space-y-3 border-t border-gray-100 pt-3">
                                    @csrf
                                    <label class="flex gap-2"><input type="checkbox" name="consent" value="1" required class="mt-0.5 rounded border-gray-300"> <span>I made this work and agree that VBC may show this profile and these photos on its website.</span></label>
                                    <x-primary-button>Send for approval</x-primary-button>
                                </form>
                            @endunless
                        @endcan
                        @can('withdraw', $profile)
                            <form method="POST" action="{{ route('admin.designers.withdraw', $profile) }}">@csrf<x-secondary-button type="submit">Take back to edit</x-secondary-button></form>
                        @endcan
                    </section>

                    @if ($canReview)
                        @if ($profile->status !== App\Enums\ProfileStatus::Approved)
                            <section class="bg-white shadow-sm rounded-lg p-6 space-y-5">
                                @unless ($missing)
                                    <form method="POST" action="{{ route('admin.designers.approve', $profile) }}" class="space-y-3">
                                        @csrf
                                        <input type="hidden" name="version" value="{{ $profile->version() }}">
                                        @unless ($profile->consented_at)
                                            <label class="flex gap-2"><input type="checkbox" name="consent" value="1" required class="mt-0.5 rounded border-gray-300"> <span>The designer agreed to be shown on the site.</span></label>
                                        @endunless
                                        @if ($profile->status !== App\Enums\ProfileStatus::Waiting)
                                            <x-input-label for="note" value="Why are you approving it for them?" />
                                            <x-text-input id="note" name="note" class="block w-full" placeholder="e.g. Agreed on WhatsApp on 30 December" maxlength="1000" required />
                                        @endif
                                        <x-primary-button>Approve</x-primary-button>
                                    </form>
                                @endunless
                                <form method="POST" action="{{ route('admin.designers.send-back', $profile) }}" class="space-y-3">
                                    @csrf
                                    <x-input-label for="review_note" value="Message to the designer" />
                                    <textarea id="review_note" name="review_note" rows="3" required maxlength="2000" class="block w-full border-gray-300 rounded-md shadow-sm text-sm">{{ old('review_note') }}</textarea>
                                    <div class="flex flex-wrap gap-2">
                                        <x-secondary-button type="submit" name="decision" value="changes">Ask for changes</x-secondary-button>
                                        <x-danger-button name="decision" value="rejected">Reject</x-danger-button>
                                    </div>
                                </form>
                            </section>
                        @endif
                        @if ($profile->isPublished())
                            <form method="POST" action="{{ route('admin.designers.unpublish', $profile) }}" class="bg-white shadow-sm rounded-lg p-6 space-y-3" onsubmit="return confirm('Take this profile and its designs off the site?')">
                                @csrf
                                <x-input-label for="off-note" value="Reason (optional)" />
                                <x-text-input id="off-note" name="note" class="block w-full" maxlength="1000" />
                                <x-secondary-button type="submit">Take off the site</x-secondary-button>
                                <p class="text-gray-500">Hides the profile and its designs. Nothing is deleted.</p>
                            </form>
                        @endif
                        @can('update', $profile->user)
                            <p><a class="text-indigo-600 hover:underline" href="{{ route('admin.users.edit', $profile->user) }}">Account, password link and suspension</a></p>
                        @endcan
                    @endif
                </div>
            </div>

            @if ($activities->isNotEmpty())
                <section>
                    <h3 class="mb-2 font-semibold text-gray-800">History</h3>
                    @include('admin.activity.table')
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
