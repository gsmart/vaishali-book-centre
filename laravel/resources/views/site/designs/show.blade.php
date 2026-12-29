@extends('layouts.site')

@section('title', $design->title.' | Vaishali Book Centre')
@section('heading', $design->title)
@section('breadcrumb')
    <a href="{{ route('designs.index') }}">{{ $section }}</a><span class="delimiter"></span>{{ $design->title }}
@endsection
@section('banner', asset('theme/media/banner/vbc_about.jpg.jpeg'))

@section('content')
    @include('site.products.detail', ['product' => $design, 'type' => 'design', 'category' => $design->category])
@endsection
