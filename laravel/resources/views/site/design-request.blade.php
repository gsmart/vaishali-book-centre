@extends('layouts.site')

@php
    use App\Enums\RequestFileKind;
    use App\Enums\RequestStatus;
    use App\Support\Money;

    $status = $request->status;
    $designs = $request->filesOf(RequestFileKind::Concept, 'customer');
    $finals = $request->filesOf(RequestFileKind::Final, 'customer');
    $references = $request->filesOf(RequestFileKind::Reference, 'customer');
    $file = fn ($file) => route('requests.file', [$request->token, $file]);
    $expired = $status === RequestStatus::Quoted && $request->quoteHasExpired();
@endphp

@section('title', "Design request {$request->code()} | Vaishali Book Centre")
@section('heading', 'Your design request')
@section('breadcrumb', $request->code())

@push('styles')<link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/studio.css') }}">@endpush

@section('content')
<section class="section-padding vbc-studio">
    <div class="section-container small">
        @if (session('request_status'))<div class="alert alert-success" role="status">{{ session('request_status') }}</div>@endif
        @if ($errors->any())<div class="alert alert-danger" role="alert">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

        <div class="vbc-request-status">
            <p class="vbc-request-code">{{ $request->code() }} @if ($request->is_test)<span class="vbc-demo">Test</span>@endif</p>
            <h2>{{ $status->forCustomer() }}</h2>
            @if ($request->due_on && $status === RequestStatus::Designing)<p>Expected by {{ $request->due_on->format('d M Y') }}.</p>@endif
        </div>

        @if ($status !== RequestStatus::Cancelled)
            <ol class="vbc-steps is-progress">
                @foreach (['Request sent', 'Quote', 'In design', 'Your approval', 'Delivered'] as $i => $step)
                    <li @class(['done' => $i + 1 < $status->step() || $status === RequestStatus::Delivered, 'now' => $i + 1 === $status->step() && $status !== RequestStatus::Delivered]) @if ($i + 1 === $status->step()) aria-current="step" @endif><strong>{{ $step }}</strong></li>
                @endforeach
            </ol>
        @endif

        @if ($finals->isNotEmpty())
            <section class="vbc-request-part">
                <h3>Your files</h3>
                <ul class="vbc-file-list">
                    @foreach ($finals as $final)
                        <li><a class="button vbc-solid-button" href="{{ $file($final) }}" @if ($final->url) rel="noreferrer noopener" target="_blank" @endif>{{ $final->url ? "Open files on {$final->name}" : "Download {$final->publicName()}" }}</a></li>
                    @endforeach
                </ul>
                @if ($request->licence)<p>{{ $request->licence->label() }}: {{ $request->licence->description() }}</p>@endif
            </section>
        @endif

        @if ($designs->isNotEmpty())
            <section class="vbc-request-part">
                <h3>Your design</h3>
                <div class="vbc-request-designs">
                    @foreach ($designs->reverse() as $design)
                        <figure><a href="{{ $file($design) }}" target="_blank" rel="noopener"><img src="{{ $file($design) }}" alt="Design {{ $design->id }}"></a><figcaption>Shown {{ $design->customer_at->local('d M Y') }}</figcaption></figure>
                    @endforeach
                </div>
                @if ($status === RequestStatus::Review)
                    <div class="vbc-request-actions">
                        <form method="post" action="{{ route('requests.update', $request->token) }}" onsubmit="return confirm('Approve this design? We will then prepare the final files.')">
                            @csrf<input type="hidden" name="action" value="approve">
                            <button type="submit" class="button vbc-solid-button">Approve the design</button>
                        </form>
                        @if ($request->hasRevisionsLeft())
                            <form method="post" action="{{ route('requests.update', $request->token) }}" class="vbc-field wide">
                                @csrf<input type="hidden" name="action" value="changes">
                                <label for="changes">Or tell us what to change</label>
                                <textarea id="changes" name="body" rows="4" maxlength="2000" required>{{ old('action') === 'changes' ? old('body') : '' }}</textarea>
                                <button type="submit" class="button vbc-line-button">Ask for changes</button>
                                <p class="vbc-note">Rounds of changes used: {{ $request->revisions_used }} of {{ $request->revisions }}.</p>
                            </form>
                        @else
                            <p>The rounds of changes in your quote are used up. If something is still not right, send us a message below.</p>
                        @endif
                    </div>
                @endif
            </section>
        @endif

        @if ($request->price_paise && $status !== RequestStatus::New)
            <section class="vbc-request-part">
                <h3>{{ $request->accepted_at ? 'What we agreed' : 'Your quote' }}</h3>
                <dl class="vbc-facts">
                    <div><dt>Price</dt><dd><strong>{{ Money::format($request->price_paise) }}</strong></dd></div>
                    @if ($request->advance_percent)<div><dt>Advance</dt><dd>{{ Money::format($request->advancePaise()) }} before work starts, the rest before we release the files</dd></div>@endif
                    <div><dt>What we make</dt><dd class="keep-lines">{{ $request->scope }}</dd></div>
                    <div><dt>Files you get</dt><dd>{{ $request->deliverables }}</dd></div>
                    <div><dt>Rights</dt><dd>{{ $request->licence->label() }}. {{ $request->licence->description() }}</dd></div>
                    <div><dt>Time</dt><dd>{{ $request->days }} {{ Str::plural('day', $request->days) }} after work starts</dd></div>
                    <div><dt>Changes</dt><dd>{{ $request->revisions }} {{ Str::plural('round', $request->revisions) }} included</dd></div>
                    @if ($request->designer)<div><dt>Designer</dt><dd>{{ $request->designer->code() }}</dd></div>@endif
                    @if ($request->terms)<div><dt>Terms</dt><dd class="keep-lines">{{ $request->terms }}</dd></div>@endif
                    @if ($request->accepted_at)
                        <div><dt>Accepted</dt><dd>{{ $request->accepted_at->local() }} by {{ $request->accepted_name }}</dd></div>
                        <div><dt>Paid</dt><dd>{{ Money::format($request->paidPaise()) }}@if ($request->balancePaise()), {{ Money::format($request->balancePaise()) }} to pay @endif</dd></div>
                    @else
                        <div><dt>Valid until</dt><dd>{{ $request->valid_until->format('d M Y') }}</dd></div>
                    @endif
                </dl>
                @if ($expired)
                    <p>This quote has expired. Send us a message below and we will renew it.</p>
                @elseif ($status === RequestStatus::Quoted)
                    <form method="post" action="{{ route('requests.update', $request->token) }}" class="vbc-accept">
                        @csrf<input type="hidden" name="action" value="accept"><input type="hidden" name="version" value="{{ $request->quoteVersion() }}">
                        <div class="vbc-field"><label for="accepted_name">Your name</label><input id="accepted_name" name="accepted_name" maxlength="120" required value="{{ old('accepted_name', $request->name) }}"></div>
                        <label class="vbc-check"><input type="checkbox" name="agree" value="1" required> <span>I accept this quote, including the price, rights and terms above.</span></label>
                        <button type="submit" class="button vbc-solid-button">Accept the quote</button>
                    </form>
                @endif
            </section>
        @endif

        <section class="vbc-request-part">
            <h3>Messages</h3>
            @foreach ($request->messages as $message)
                <div @class(['vbc-message', 'from-vbc' => $message->from_team])><p>{{ $message->body }}</p><small>{{ $message->from_team ? 'VBC' : 'You' }}, {{ $message->created_at->local() }}</small></div>
            @endforeach
            <form method="post" action="{{ route('requests.update', $request->token) }}" class="vbc-field wide">
                @csrf<input type="hidden" name="action" value="message">
                <label for="message">Write to us</label>
                <textarea id="message" name="body" rows="3" maxlength="2000" required>{{ old('action') === 'message' ? old('body') : '' }}</textarea>
                <button type="submit" class="button vbc-line-button">Send message</button>
            </form>
        </section>

        <section class="vbc-request-part">
            <h3>What you asked for</h3>
            <p class="keep-lines">{{ $request->brief }}</p>
            <dl class="vbc-facts">
                @foreach (array_filter([
                    'Jewellery' => $request->category?->name,
                    'Style' => $request->styleLabel(),
                    'Designs' => $request->quantity,
                    'Budget' => $request->budget_paise ? Money::format($request->budget_paise) : null,
                    'Needed by' => $request->needed_by?->format('d M Y'),
                ]) as $label => $value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
            </dl>
            @if ($references->isNotEmpty())<p>Your files: @foreach ($references as $reference)<a href="{{ $file($reference) }}">{{ $reference->name }}</a>@if (! $loop->last), @endif @endforeach</p>@endif
        </section>

        <p class="vbc-note">Anyone with the address of this page can open it, so share it only with people you trust.</p>
        @if (! $request->user_id && auth()->user()?->hasRole(App\Enums\Role::Jeweller))
            <form method="post" action="{{ route('requests.claim', $request->token) }}">@csrf<button type="submit" class="button vbc-line-button">Save to my account</button></form>
        @endif
    </div>
</section>
@endsection
