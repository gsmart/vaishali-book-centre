@php
    use App\Enums\RequestFileKind;
    use App\Enums\RequestStatus;

    $open = fn (RequestFileKind $kind) => in_array($request->status, app(App\Services\DesignRequests::class)->statusesFor($kind, auth()->user()), true);
@endphp
{{-- The designer's view. Never show the customer, their own words, the price or the other thread here. --}}
<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Job {{ $request->code() }}</h2></x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 grid gap-6 lg:grid-cols-3">
            <x-input-error :messages="$errors->get('step')" class="lg:col-span-3" />
            <div class="lg:col-span-2 space-y-6">
                <section class="bg-white shadow-sm rounded-lg p-6 space-y-4 text-sm">
                    <h3 class="font-semibold text-gray-800">What to make</h3>
                    <p class="whitespace-pre-line break-words">{{ $request->designer_brief }}</p>
                    @if ($request->accepted_at)<div><h4 class="text-gray-500">Agreed with the customer</h4><p class="mt-1 whitespace-pre-line break-words">{{ $request->scope }}</p></div>@endif
                    @php $references = $request->filesOf(RequestFileKind::Reference, 'designer'); @endphp
                    @if ($references->isNotEmpty())
                        <div><h4 class="text-gray-500">References</h4><div class="divide-y divide-gray-100">@foreach ($references as $file)@include('admin.requests.file', ['name' => $file->publicName()])@endforeach</div></div>
                    @endif
                </section>

                <section class="bg-white shadow-sm rounded-lg p-6 space-y-5 text-sm">
                    <h3 class="font-semibold text-gray-800">Your work</h3>
                    @php $work = $request->files->whereNotNull('designer_at')->where('kind', '!==', RequestFileKind::Reference); @endphp
                    @if ($work->isNotEmpty())<div class="divide-y divide-gray-100">@foreach ($work as $file)@include('admin.requests.file', ['name' => $file->kind->label().': '.$file->name])@endforeach</div>@endif
                    @if ($open(RequestFileKind::Concept))
                        @include('admin.requests.add-files', ['kind' => RequestFileKind::Concept, 'label' => 'Add designs to show the customer', 'hint' => 'Pictures only. We store a small copy with the VBC watermark and check it before the customer sees it.'])
                    @endif
                    @if ($open(RequestFileKind::Final))
                        @include('admin.requests.add-files', ['kind' => RequestFileKind::Final, 'label' => 'Add final files', 'hint' => 'Expected: '.$request->deliverables.'. The customer gets them only when VBC releases them. Up to '.round(App\Support\PrivateFiles::maxKilobytes() / 1024).' MB each.'])
                    @elseif ($work->isEmpty() && ! $open(RequestFileKind::Concept))
                        <p class="text-gray-500">You can upload here after the work has started.</p>
                    @endif
                </section>

                @include('admin.requests.messages', ['thread' => 'designer', 'label' => 'Messages with VBC', 'them' => 'You'])
            </div>

            <aside class="bg-white shadow-sm rounded-lg p-6 space-y-4 text-sm self-start">
                <div>@include('admin.partials.status-badge', ['status' => $request->status])</div>
                <p class="text-gray-700">{{ $request->status->forDesigner() }}</p>
                <dl class="space-y-3">
                    @foreach (array_filter([
                        'Due' => $request->due_on?->format('d M Y'),
                        'Time' => $request->days && ! $request->due_on ? $request->days.' '.Str::plural('day', $request->days).' after the start' : null,
                        'Jewellery' => $request->category?->name,
                        'Style' => $request->styleLabel(),
                        'Number of designs' => $request->quantity,
                        'Files to deliver' => $request->deliverables,
                        'Rounds of changes' => $request->revisions !== null ? "{$request->revisions_used} of {$request->revisions} used" : null,
                        'Your fee' => $request->price_paise ? App\Support\Money::format($request->designerFeePaise()).($request->settled_at ? ', paid' : '') : null,
                    ]) as $label => $value)<div><dt class="text-gray-500">{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
                </dl>
            </aside>
        </div>
    </div>
</x-app-layout>
