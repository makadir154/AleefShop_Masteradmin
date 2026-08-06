@extends('layouts.landing.app')
@section('title', config('app.name', 'AleefMart'))
@section('content')
<section class="py-5"><div class="container py-5"><div class="text-center mx-auto" style="max-width:760px"><h1>{{ config('app.name', 'AleefMart') }}</h1><p class="text-muted">{{ translate('messages.custom_landing_page_content_is_not_available') }}</p><a href="{{ route('home') }}" class="cmn--btn">{{ translate('messages.home') }}</a></div></div></section>
@endsection
