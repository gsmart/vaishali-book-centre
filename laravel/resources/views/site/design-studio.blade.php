@extends('layouts.site')

@section('title', 'Custom Design Studio | Vaishali Book Centre')
@section('heading', 'Custom Design Studio')
@section('breadcrumb', 'Custom Design Studio')

@push('styles')<link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/studio.css') }}">@endpush
@push('scripts')@vite('resources/js/shrink.js')@endpush

@section('content')
<section class="section-padding vbc-studio">
    <div class="section-container small">
        <div class="vbc-studio-intro">
            <h2>Have a piece designed for you</h2>
            <p>Tell us what you need. VBC finds a suitable designer, agrees the price with you and looks after the work until you have the files.</p>
        </div>

        <ol class="vbc-steps">
            @foreach (['Tell us' => 'Send your idea, budget and date.', 'Quote' => 'We match a designer and send a price.', 'Agree' => 'Accept the quote and pay the advance.', 'Design' => 'See the design and ask for changes.', 'Delivery' => 'Get the agreed files.'] as $step => $text)
                <li><strong>{{ $step }}</strong><span>{{ $text }}</span></li>
            @endforeach
        </ol>

        <form action="{{ route('design-studio.store') }}#studio-form" method="post" enctype="multipart/form-data" id="studio-form" class="vbc-studio-form">
            @csrf
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">@foreach ($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
            @endif
            <div style="position:absolute;left:-9999px" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

            @if ($designer)
                <p class="vbc-studio-designer">
                    <img src="{{ $designer->photoUrls()[0] ?? '' }}" alt="" width="64" height="64">
                    <span><strong>{{ $designer->publicName() }}</strong><br>We will ask this designer first. <a href="{{ route('design-studio') }}">Remove</a></span>
                </p>
                <input type="hidden" name="designer" value="{{ $designer->slug() }}">
            @endif

            <div class="vbc-field wide">
                <label for="brief">What would you like us to design?</label>
                <textarea id="brief" name="brief" rows="6" maxlength="3000" required placeholder="For example: a light bridal necklace with matching earrings, 22K gold, about 40 g">{{ old('brief') }}</textarea>
            </div>
            <div class="vbc-field">
                <label for="category_id">Jewellery</label>
                <select id="category_id" name="category_id">
                    <option value="">Not sure or something else</option>
                    @foreach ($categories as $category)<option value="{{ $category->id }}" @selected((string) $category->id === old('category_id'))>{{ $category->name }}</option>@endforeach
                </select>
            </div>
            <div class="vbc-field">
                <label for="style">Style</label>
                <select id="style" name="style">
                    <option value="">No preference</option>
                    @foreach (config('vbc.design_styles') as $value => $label)<option value="{{ $value }}" @selected($value === old('style'))>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div class="vbc-field third">
                <label for="quantity">Number of designs</label>
                <input id="quantity" name="quantity" type="number" min="1" max="1000000" inputmode="numeric" value="{{ old('quantity', 1) }}">
            </div>
            <div class="vbc-field third">
                <label for="budget">Budget in ₹ <small>optional</small></label>
                <input id="budget" name="budget" type="number" min="1" inputmode="numeric" value="{{ old('budget') }}">
            </div>
            <div class="vbc-field third">
                <label for="needed_by">Needed by <small>optional</small></label>
                <input id="needed_by" name="needed_by" type="date" min="{{ now(config('vbc.timezone'))->toDateString() }}" value="{{ old('needed_by') }}">
            </div>
            <div class="vbc-field wide">
                <label for="references">Photos, sketches or PDF <small>optional, up to {{ App\Models\DesignRequest::MAX_REFERENCES }}</small></label>
                <input id="references" name="references[]" type="file" accept="image/jpeg,image/png,image/webp,application/pdf" multiple data-shrink>
            </div>

            <div class="vbc-field third">
                <label for="name">Your name</label>
                <input id="name" name="name" maxlength="120" autocomplete="name" required value="{{ old('name', $customer?->name) }}">
            </div>
            <div class="vbc-field third">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" type="tel" maxlength="20" autocomplete="tel" required value="{{ old('phone', $customer?->phone) }}">
            </div>
            <div class="vbc-field third">
                <label for="email">Email <small>optional</small></label>
                <input id="email" name="email" type="email" maxlength="190" autocomplete="email" value="{{ old('email', $customer?->email) }}">
            </div>
            <div class="vbc-field wide">
                <button type="submit" class="button vbc-solid-button">Send my request</button>
                <p class="vbc-note">There is nothing to pay now. Only VBC sees your name and contact details, not the designer.</p>
            </div>
        </form>
    </div>
</section>
@endsection
