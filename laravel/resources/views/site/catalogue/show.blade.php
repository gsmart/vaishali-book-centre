@extends('layouts.site')

@section('title', $catalogue->title.' | Vaishali Book Centre')
@section('heading', $catalogue->title)
@section('breadcrumb')
    <a href="{{ route('catalogue.index') }}">Catalogue</a><span class="delimiter"></span>{{ $catalogue->title }}
@endsection
@section('banner', asset('theme/media/banner/vbc_catalogue_banner.jpg.jpeg'))

@section('content')
    @include('site.products.detail', ['product' => $catalogue, 'type' => 'catalogue'])
@endsection
