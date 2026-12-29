{{-- From html/page-404.html --}}
@extends('layouts.site')

@section('title', 'Page not found | Vaishali Book Centre')

@section('content')
    <div class="section-padding">
        <div class="section-container p-l-r">
            <div class="page-404">
                <div class="content-page-404">
                    <div class="title-error">404</div>
                    <div class="sub-title">Oops! That page can't be found.</div>
                    <div class="sub-error">We're really sorry but we can't seem to find the page you were looking for.</div>
                    <a class="button" href="{{ route('home') }}">Back to the homepage</a>
                </div>
            </div>
        </div>
    </div>
@endsection
