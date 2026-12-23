@extends('layouts.site')

@section('title', $box->name.' | Vaishali Book Centre')
@section('heading', $box->name)
@section('breadcrumb')
    <a href="{{ route('boxes.index') }}">Packaging &amp; Boxes</a><span class="delimiter"></span>{{ $box->name }}
@endsection

@section('content')
    <section class="section section-padding">
        <div class="section-container">
            <div class="row vbc-box-detail">
                <div class="col-lg-6 col-md-12">
                    <img class="vbc-box-detail-image" src="{{ $box->image ? Storage::disk(config('filesystems.uploads'))->url($box->image) : asset('theme/media/product/jewellery01.webp') }}" alt="{{ $box->name }}">
                </div>
                <div class="col-lg-6 col-md-12">
                    <p class="vbc-box-code">Product code: {{ $box->code }}</p>
                    <p class="vbc-box-category">{{ $box->category->fullName() }}</p>

                    @if ($box->description)
                        <p class="vbc-box-description">{{ $box->description }}</p>
                    @endif

                    <table class="vbc-box-specs">
                        @if ($box->material)<tr><th>Material</th><td>{{ $box->material }}</td></tr>@endif
                        @if ($box->sizeList())<tr><th>Sizes</th><td>{{ implode(', ', $box->sizeList()) }}</td></tr>@endif
                        @if ($box->colourList())<tr><th>Colours</th><td>{{ implode(', ', $box->colourList()) }}</td></tr>@endif
                    </table>

                    @if ($box->specifications)
                        <p class="vbc-box-description" style="white-space: pre-line">{{ $box->specifications }}</p>
                    @endif

                    <div id="enquiry" class="vbc-box-enquiry">
                        <h3>Send an enquiry</h3>

                        @if (session('enquiry_sent'))
                            <div class="alert alert-success">{{ session('enquiry_sent') }}</div>
                        @endif

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                                </ul>
                            </div>
                        @endif

                        {{-- TODO(whatsapp): WhatsApp enquiry button is out of scope for now (email and SMS only). --}}
                        <form method="POST" action="{{ route('boxes.enquiry', $box) }}#enquiry">
                            @csrf
                            <div style="position:absolute;left:-9999px" aria-hidden="true">
                                <label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
                            </div>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <input type="text" name="name" class="form-control" placeholder="Your name *" value="{{ old('name') }}" required maxlength="120">
                                </div>
                                <div class="col-md-6 form-group">
                                    <input type="tel" name="phone" class="form-control" placeholder="Phone *" value="{{ old('phone') }}" required maxlength="20">
                                </div>
                                <div class="col-md-6 form-group">
                                    <input type="email" name="email" class="form-control" placeholder="Email" value="{{ old('email') }}" maxlength="190">
                                </div>
                                <div class="col-md-6 form-group">
                                    <input type="number" name="quantity" class="form-control" placeholder="Quantity" value="{{ old('quantity') }}" min="1">
                                </div>
                                <div class="col-12 form-group">
                                    <textarea name="message" class="form-control" rows="4" placeholder="Your message" maxlength="2000">{{ old('message') }}</textarea>
                                </div>
                            </div>
                            <button type="submit" class="button">Send enquiry</button>
                        </form>
                    </div>
                </div>
            </div>

            @if ($related->isNotEmpty())
                <h3 class="vbc-box-related-title">More in {{ $box->category->name }}</h3>
                <div class="vbc-packaging-product-grid">
                    @foreach ($related as $item)
                        <article class="vbc-packaging-product-card">
                            <a class="vbc-packaging-product-image" href="{{ route('boxes.show', $item) }}">
                                <img src="{{ $item->image ? Storage::disk(config('filesystems.uploads'))->url($item->image) : asset('theme/media/product/jewellery01.webp') }}" alt="{{ $item->name }}" loading="lazy">
                            </a>
                            <a class="vbc-packaging-view-button" href="{{ route('boxes.show', $item) }}">VIEW DETAILS</a>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
