@php
    use App\Enums\RequestFileKind;
    use App\Enums\RequestStatus;
    use App\Enums\RequestStep;
    use App\Support\Money;

    $status = $request->status;
    $today = now(config('vbc.timezone'));
    $canQuote = in_array($status, [RequestStatus::New, RequestStatus::Quoted, RequestStatus::Accepted], true);
    $references = $request->filesOf(RequestFileKind::Reference);
    $concepts = $request->filesOf(RequestFileKind::Concept);
    $finals = $request->filesOf(RequestFileKind::Final);
    $open = fn (RequestFileKind $kind) => in_array($status, app(App\Services\DesignRequests::class)->statusesFor($kind, auth()->user()), true);
    $quoteFailed = $errors->hasAny(['price', 'advance_percent', 'commission_percent', 'days', 'revisions', 'licence', 'scope', 'deliverables', 'terms', 'valid_until']);
    $whatsapp = App\Support\WhatsApp::url($request->phone, "Hello {$request->name}, this is Vaishali Book Centre. Your design request {$request->code()}: {$request->trackingUrl()}");
@endphp
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $request->code() }} <span class="font-normal text-gray-600">{{ $request->name }}</span>
            @if ($request->is_test)<span class="rounded bg-purple-100 px-1.5 text-sm font-normal text-purple-800">Test</span>@endif
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if ($errors->any())<div role="alert" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif

            <a href="#next-step" class="flex items-center justify-between rounded-lg bg-white p-4 text-sm shadow-sm lg:hidden">@include('admin.partials.status-badge', ['status' => $status]) <span class="text-indigo-600">Next step, customer and payments</span></a>
            <div class="grid gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2 space-y-6">
                    <section class="bg-white shadow-sm rounded-lg p-6 space-y-4 text-sm">
                        <h3 class="font-semibold text-gray-800">What the customer wants</h3>
                        <p class="whitespace-pre-line break-words">{{ $request->brief }}</p>
                        <dl class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                            @foreach ([
                                'Jewellery' => $request->category?->name, 'Style' => $request->styleLabel(), 'Number of designs' => $request->quantity,
                                'Budget' => $request->budget_paise ? Money::format($request->budget_paise) : null, 'Needed by' => $request->needed_by?->format('d M Y'),
                                'Wanted designer' => $request->preferredDesigner?->code(),
                            ] as $label => $value)<div><dt class="text-gray-500">{{ $label }}</dt><dd>{{ $value ?? '-' }}</dd></div>@endforeach
                        </dl>
                        @if ($references->isNotEmpty())<div class="divide-y divide-gray-100">@foreach ($references as $file)@include('admin.requests.file', ['name' => $file->name])@endforeach</div>@endif
                    </section>

                    @unless ($status->isClosed())
                        <section class="bg-white shadow-sm rounded-lg p-6 text-sm">
                            <details @if (! $request->designer_id || $errors->hasAny(['designer_id', 'designer_brief'])) open @endif>
                                <summary class="cursor-pointer font-semibold text-gray-800">Designer: {{ $request->designer ? "{$request->designer->code()} ({$request->designer->user->name})" : 'not chosen' }}</summary>
                                <form method="POST" action="{{ route('admin.requests.assign', $request) }}" class="mt-4 space-y-4">
                                    @csrf @method('PUT')
                                    <div>
                                        <x-input-label for="designer_id" value="Designer" />
                                        <select id="designer_id" name="designer_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
                                            <option value="">Nobody yet</option>
                                            @foreach ($designers as $designer)<option value="{{ $designer->id }}" @selected((string) $designer->id === (string) old('designer_id', $request->designer_id ?? $request->preferred_designer_id))>{{ $designer->code() }}, {{ $designer->user->name }}{{ $designer->specialisation ? ", {$designer->specialisation}" : '' }}{{ $designer->isPublished() ? '' : ' (profile not approved)' }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div>
                                        <x-input-label for="designer_brief" value="What the designer reads" />
                                        <textarea id="designer_brief" name="designer_brief" rows="4" maxlength="3000" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">{{ old('designer_brief', $request->designer_brief ?? $request->brief) }}</textarea>
                                        <p class="mt-1 text-gray-500">The designer never sees the customer's name, contact details, budget or price. Take out anything here that tells who the customer is.</p>
                                    </div>
                                    @if ($references->isNotEmpty())
                                        <fieldset><legend class="font-medium text-gray-700">Files the designer may open</legend>
                                            @foreach ($references as $file)<label class="mt-1 flex items-center gap-2"><input type="checkbox" name="references[]" value="{{ $file->id }}" class="rounded border-gray-300" @checked(! $request->designer_id || $file->designer_at)> {{ $file->name }}</label>@endforeach
                                        </fieldset>
                                    @endif
                                    <x-primary-button>Save designer</x-primary-button>
                                </form>
                            </details>
                        </section>
                    @endunless

                    <section class="bg-white shadow-sm rounded-lg p-6 text-sm">
                        <details @if ($status === RequestStatus::New || $quoteFailed) open @endif>
                            <summary class="cursor-pointer font-semibold text-gray-800">Quote: {{ $request->price_paise ? Money::format($request->price_paise) : 'not made yet' }}</summary>
                            @if ($canQuote)
                                <form method="POST" action="{{ route('admin.requests.quote', $request) }}" class="mt-4 space-y-4">
                                    @csrf @method('PUT')
                                    @if ($status === RequestStatus::Accepted)<p class="rounded bg-amber-50 p-3 text-amber-900">The customer accepted this quote. If you send a changed one, they must accept it again.</p>@endif
                                    <div class="grid sm:grid-cols-3 gap-4">
                                        <div><x-input-label for="price" value="Price for the customer (₹)" /><x-text-input id="price" name="price" type="number" min="1" required class="mt-1 block w-full" :value="old('price', $request->price_paise ? intdiv($request->price_paise, 100) : null)" /></div>
                                        @foreach (['advance_percent' => 'Advance (%)', 'commission_percent' => 'VBC commission (%)', 'days' => 'Days', 'revisions' => 'Rounds of changes'] as $field => $label)
                                            <div><x-input-label :for="$field" :value="$label" /><x-text-input :id="$field" :name="$field" type="number" min="0" required class="mt-1 block w-full" :value="old($field, $request->$field ?? $defaults[$field])" /></div>
                                        @endforeach
                                        <div><x-input-label for="valid_until" value="Valid until" /><x-text-input id="valid_until" name="valid_until" type="date" required class="mt-1 block w-full" :value="old('valid_until', $request->valid_until && ! $request->quoteHasExpired() ? $request->valid_until->toDateString() : $today->copy()->addDays($defaults['valid_days'])->toDateString())" /></div>
                                    </div>
                                    <div><x-input-label for="scope" value="What we make" /><textarea id="scope" name="scope" rows="3" maxlength="3000" required class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">{{ old('scope', $request->scope) }}</textarea></div>
                                    <div class="grid sm:grid-cols-2 gap-4">
                                        <div><x-input-label for="deliverables" value="Files the customer gets" /><x-text-input id="deliverables" name="deliverables" required maxlength="500" class="mt-1 block w-full" placeholder="e.g. STL and JPG" :value="old('deliverables', $request->deliverables)" /></div>
                                        <div><x-input-label for="licence" value="Rights" /><select id="licence" name="licence" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">@foreach (App\Enums\LicenceType::cases() as $licence)<option value="{{ $licence->value }}" @selected(old('licence', $request->licence?->value) === $licence->value)>{{ $licence->label() }}: {{ $licence->description() }}</option>@endforeach</select></div>
                                    </div>
                                    <div>
                                        <x-input-label for="terms" value="Terms" />
                                        <textarea id="terms" name="terms" rows="3" maxlength="3000" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">{{ old('terms', $request->quoted_at ? $request->terms : $defaults['terms']) }}</textarea>
                                        <p class="mt-1 text-gray-500">Write what happens if the customer cancels. The owner can save a standard text under Quote defaults.</p>
                                    </div>
                                    <x-primary-button>{{ $request->quoted_at ? 'Send changed quote' : 'Send quote' }}</x-primary-button>
                                </form>
                            @elseif ($request->price_paise)
                                <dl class="mt-4 grid grid-cols-2 sm:grid-cols-3 gap-4">
                                    @foreach (['Advance' => Money::format($request->advancePaise()), 'Commission' => $request->commission_percent.'%', 'Designer gets' => Money::format($request->designerFeePaise()), 'Days' => $request->days, 'Rounds of changes' => "{$request->revisions_used} of {$request->revisions} used", 'Rights' => $request->licence->label(), 'Files' => $request->deliverables] as $label => $value)<div><dt class="text-gray-500">{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
                                </dl>
                                <p class="mt-4 whitespace-pre-line break-words">{{ $request->scope }}</p>
                                @if ($request->terms)<p class="mt-4 whitespace-pre-line break-words text-gray-600">{{ $request->terms }}</p>@endif
                            @endif
                        </details>
                    </section>

                    @if ($concepts->isNotEmpty() || $open(RequestFileKind::Concept))
                        <section class="bg-white shadow-sm rounded-lg p-6 space-y-5 text-sm">
                            <h3 class="font-semibold text-gray-800">Designs</h3>
                            @if ($concepts->isNotEmpty())
                                <form method="POST" action="{{ route('admin.requests.share', $request) }}" class="space-y-3">
                                    @csrf
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                        @foreach ($concepts as $file)
                                            <div>
                                                <a href="{{ route('admin.requests.files.show', [$request, $file]) }}" target="_blank" rel="noopener"><img src="{{ route('admin.requests.files.show', [$request, $file]) }}" alt="Design {{ $file->id }}" loading="lazy" class="aspect-square w-full rounded object-cover"></a>
                                                @if ($file->customer_at)<span class="text-green-700">Shown to customer</span>
                                                @elseif ($open(RequestFileKind::Concept))<label class="mt-1 flex items-center gap-2"><input type="checkbox" name="files[]" value="{{ $file->id }}" checked class="rounded border-gray-300"> Show</label>@endif
                                            </div>
                                        @endforeach
                                    </div>
                                    @if ($open(RequestFileKind::Concept) && $concepts->whereNull('customer_at')->isNotEmpty())
                                        <x-text-input name="message" maxlength="2000" class="block w-full text-sm" placeholder="Message to the customer (optional)" aria-label="Message to the customer" />
                                        <x-primary-button>Show to customer</x-primary-button>
                                    @endif
                                </form>
                            @endif
                            @if ($open(RequestFileKind::Concept))
                                @include('admin.requests.add-files', ['kind' => RequestFileKind::Concept, 'label' => 'Add designs yourself', 'hint' => 'Pictures only. We store a small copy with the VBC watermark.'])
                            @endif
                        </section>
                    @endif

                    @if ($finals->isNotEmpty() || $open(RequestFileKind::Final))
                        <section class="bg-white shadow-sm rounded-lg p-6 space-y-5 text-sm">
                            <h3 class="font-semibold text-gray-800">Final files</h3>
                            @if ($finals->isNotEmpty())<div class="divide-y divide-gray-100">@foreach ($finals as $file)@include('admin.requests.file', ['name' => $file->name])@endforeach</div>@endif
                            @if ($open(RequestFileKind::Final))
                                @include('admin.requests.add-files', ['kind' => RequestFileKind::Final, 'label' => 'Add final files yourself', 'hint' => ($status === RequestStatus::Delivered ? 'The customer sees new files at once.' : 'The customer gets them only when you release them.').' Up to '.round(App\Support\PrivateFiles::maxKilobytes() / 1024).' MB each.'])
                            @endif
                        </section>
                    @endif

                    @include('admin.requests.messages', ['messages' => $request->messages->where('thread', 'customer'), 'thread' => 'customer', 'label' => 'Messages with the customer', 'them' => $request->name])
                    @if ($request->designer_id)
                        @include('admin.requests.messages', ['messages' => $request->messages->where('thread', 'designer'), 'thread' => 'designer', 'label' => 'Messages with the designer', 'them' => $request->designer->code()])
                    @endif
                </div>

                <div class="space-y-6 text-sm" id="next-step">
                    <section class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                        <div>@include('admin.partials.status-badge', ['status' => $status])</div>
                        @switch($status)
                            @case(RequestStatus::New)
                                <p>Choose a designer, ask if they are free, then send the quote.</p>
                                @break
                            @case(RequestStatus::Quoted)
                                <p>Waiting for the customer to accept{{ $request->quoteHasExpired() ? '. The quote has expired' : ' until '.$request->valid_until->format('d M Y') }}.</p>
                                @include('admin.requests.step-form', ['step' => RequestStep::Accept, 'label' => 'Accept for the customer', 'note' => 'How did they agree? e.g. By phone', 'required' => true, 'quiet' => true])
                                @break
                            @case(RequestStatus::Accepted)
                                <p>Accepted by {{ $request->accepted_name }} on {{ $request->accepted_at->local() }}.</p>
                                @if ($missing = $request->missingToStart())<p class="rounded bg-amber-50 p-3 text-amber-900">Before you start: {{ implode(', ', $missing) }}.</p>@endif
                                @include('admin.requests.step-form', ['step' => RequestStep::Start, 'label' => 'Start the work', 'note' => $missing ? 'Reason to start anyway' : null, 'required' => (bool) $missing])
                                @break
                            @case(RequestStatus::Designing)
                                <p>The designer is working on it. Due {{ $request->due_on?->format('d M Y') }}.</p>
                                @if ($request->revisions_used)<p class="rounded bg-amber-50 p-3 text-amber-900">Round {{ $request->revisions_used }} of {{ $request->revisions }}: tell the designer what the customer wants changed.</p>@endif
                                @break
                            @case(RequestStatus::Review)
                                <p>Waiting for the customer to look at the design.</p>
                                @include('admin.requests.step-form', ['step' => RequestStep::Approve, 'label' => 'Approve for the customer', 'note' => 'How did they agree?', 'required' => true, 'quiet' => true])
                                @include('admin.requests.step-form', ['step' => RequestStep::Changes, 'label' => 'Back to design', 'note' => 'What should change?', 'required' => true, 'quiet' => true])
                                @break
                            @case(RequestStatus::Approved)
                                <p>The customer approved the design.</p>
                                @if ($missing = $request->missingToDeliver())<p class="rounded bg-amber-50 p-3 text-amber-900">Before you release the files: {{ implode(', ', $missing) }}.</p>@endif
                                @include('admin.requests.step-form', ['step' => RequestStep::Deliver, 'label' => 'Release files to customer', 'note' => $missing ? 'Reason to release anyway' : null, 'required' => (bool) $missing])
                                @break
                            @case(RequestStatus::Delivered)
                                <p>Delivered {{ $request->delivered_at->local() }}.</p>
                                @if ($request->settled_at)<p>Designer paid {{ $request->settled_at->local('d M Y') }}: {{ Money::format($request->designerFeePaise()) }}.</p>
                                @elseif ($request->designer_id)
                                    <p>Pay the designer {{ Money::format($request->designerFeePaise()) }}, then mark it here.</p>
                                    @include('admin.requests.step-form', ['step' => RequestStep::Settle, 'label' => 'Designer is paid', 'note' => 'Payment reference (optional)'])
                                @endif
                                @break
                            @case(RequestStatus::Cancelled)
                                @include('admin.requests.step-form', ['step' => RequestStep::Reopen, 'label' => 'Open again', 'note' => 'Reason (optional)', 'quiet' => true])
                                @break
                        @endswitch
                    </section>

                    <section class="bg-white shadow-sm rounded-lg p-6 space-y-3">
                        <h3 class="font-semibold text-gray-800">Customer</h3>
                        <p>{{ $request->name }}<br><a href="tel:{{ $request->phone }}" class="text-indigo-600">{{ $request->phone }}</a>@if ($request->email)<br><span class="break-all">{{ $request->email }}</span>@endif @if ($request->user)<br><span class="text-gray-500">Has an account</span>@endif</p>
                        <div x-data="{ copied: false }" class="flex flex-wrap items-center gap-2">
                            <a href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md text-xs font-semibold text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50">WhatsApp</a>
                            <x-secondary-button @click="navigator.clipboard.writeText('{{ $request->trackingUrl() }}').then(() => copied = true)"><span x-text="copied ? 'Copied' : 'Copy link'">Copy link</span></x-secondary-button>
                            <a href="{{ $request->trackingUrl() }}" target="_blank" rel="noopener" class="text-indigo-600 hover:underline">Open their page</a>
                        </div>
                        <p class="text-gray-500">Anyone with this link can open the request and accept the quote. Send it only to the customer.</p>
                    </section>

                    @if ($request->price_paise)
                        <section class="bg-white shadow-sm rounded-lg p-6 space-y-3">
                            <h3 class="font-semibold text-gray-800">Payments</h3>
                            <p>{{ Money::format($request->paidPaise()) }} of {{ Money::format($request->price_paise) }} received</p>
                            @if ($request->payments->isNotEmpty())
                                <ul class="divide-y divide-gray-100">
                                    @foreach ($request->payments as $payment)
                                        <li class="py-2">
                                            <span @class(['line-through text-gray-500' => $payment->voided_at])>{{ Money::format($payment->amount_paise) }}, {{ $payment->method->label() }}, {{ $payment->paid_on->format('d M Y') }}</span>
                                            @if ($payment->reference)<div class="text-gray-500">{{ $payment->reference }}</div>@endif
                                            @if ($payment->voided_at)<div class="text-gray-500">Entered by mistake</div>
                                            @else
                                                <details class="text-gray-600"><summary class="cursor-pointer">Wrong entry?</summary>
                                                    <form method="POST" action="{{ route('admin.requests.payments.destroy', [$request, $payment]) }}" class="mt-2 flex gap-2">@csrf @method('DELETE')<x-text-input name="reason" required maxlength="300" placeholder="Reason" aria-label="Reason" class="min-w-0 flex-1 text-sm" /><x-secondary-button type="submit">Void</x-secondary-button></form>
                                                </details>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            <details @if ($errors->hasAny(['amount', 'method', 'paid_on', 'reference'])) open @endif><summary class="cursor-pointer font-medium text-gray-700">Add a payment</summary>
                                <form method="POST" action="{{ route('admin.requests.payments.store', $request) }}" class="mt-3 space-y-3">
                                    @csrf
                                    <div class="grid grid-cols-2 gap-3">
                                        <div><x-input-label for="direction" value="Type" /><select id="direction" name="direction" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm"><option value="received">Received</option><option value="returned" @selected(old('direction') === 'returned')>Returned</option></select></div>
                                        <div><x-input-label for="amount" value="Amount (₹)" /><x-text-input id="amount" name="amount" type="number" min="1" step="0.01" required class="mt-1 block w-full text-sm" :value="old('amount', max(0, $request->paidPaise() ? $request->balancePaise() : $request->advancePaise()) / 100 ?: null)" /></div>
                                        <div><x-input-label for="method" value="Paid by" /><select id="method" name="method" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">@foreach (App\Enums\PaymentMethod::choices() as $method)<option value="{{ $method->value }}" @selected(old('method') === $method->value)>{{ $method->label() }}</option>@endforeach</select></div>
                                        <div><x-input-label for="paid_on" value="Date" /><x-text-input id="paid_on" name="paid_on" type="date" required class="mt-1 block w-full text-sm" :max="$today->toDateString()" :value="old('paid_on', $today->toDateString())" /></div>
                                    </div>
                                    <div><x-input-label for="reference" value="Reference (optional)" /><x-text-input id="reference" name="reference" maxlength="120" class="mt-1 block w-full text-sm" :value="old('reference')" /></div>
                                    <x-secondary-button type="submit">Save payment</x-secondary-button>
                                    <p class="text-gray-500">This only writes it down. It does not charge the customer.</p>
                                </form>
                            </details>
                        </section>
                    @endif

                    @unless ($status->isClosed())
                        <details class="bg-white shadow-sm rounded-lg p-6"><summary class="cursor-pointer font-medium text-gray-700">Cancel this request</summary>
                            <div class="mt-3">@include('admin.requests.step-form', ['step' => RequestStep::Cancel, 'label' => 'Cancel request', 'note' => 'Reason', 'required' => true, 'quiet' => true])</div>
                        </details>
                    @endunless
                    @can('delete', $request)
                        <form method="POST" action="{{ route('admin.requests.destroy', $request) }}" onsubmit="return confirm('Delete this request and its files for good?')">@csrf @method('DELETE')<button class="text-red-600 hover:underline">Delete (spam or test)</button></form>
                    @endcan
                </div>
            </div>

            <section><h3 class="mb-2 font-semibold text-gray-800">History</h3>@include('admin.activity.table')</section>
        </div>
    </div>
</x-app-layout>
