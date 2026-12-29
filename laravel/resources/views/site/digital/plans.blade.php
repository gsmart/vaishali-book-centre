@extends('layouts.site')

@section('title', 'Subscription | Vaishali Book Centre')
@section('heading', 'Subscription')
@section('breadcrumb', 'Subscription')
@section('banner', asset('theme/media/banner/vbc_catalogue_banner.jpg.jpeg'))
@push('styles')<link rel="stylesheet" href="{{ App\Support\Asset::url('css/pages/library.css') }}">@endpush

@section('content')
<section class="section-padding vbc-library">
    <div class="section-container p-l-r">
        @error('order')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
        <div class="vbc-library-intro">
            <h2>Choose a plan</h2>
            <p>A plan ends on its last day. It does not renew by itself.</p>
        </div>
        <div class="vbc-plans">@foreach ($plans as $plan)@include('site.digital.plan')@endforeach</div>
    </div>
</section>
@endsection
