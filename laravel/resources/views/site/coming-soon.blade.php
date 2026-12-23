@extends('layouts.site')

@section('title', $title.' | Vaishali Book Centre')
@section('heading', $title)
@section('breadcrumb', $title)

@push('styles')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="vbc-packaging-intro">
        <div class="vbc-packaging-intro-inner">
            <h2>{{ $title }} is coming soon</h2>
            <p>We are preparing this page. Contact us to know more.</p>
            <a class="button vbc-solid-button" href="{{ route('contact', ['about' => $title]) }}#contact-form">Contact us</a>
        </div>
    </section>
@endsection
