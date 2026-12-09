@extends('user.layouts.app')

@section('title', 'التبرعات')

@section('description', 'ساهم في دعم توفير الأمصال المضادة للسموم للمصابين بلدغات الأفاعي ولسعات العقارب ولدغات العناكب في الأردن.')

@push('styles')
    @vite('resources/css/user/donations.css')
@endpush

@section('content')

    <div id="donations-page" class="donations-page">

        {{-- Hero Section --}}
        @include('user.donations.partials.hero')

        {{-- Donation Form --}}
        @include('user.donations.partials.donation-form')

        {{-- Donation Impact --}}
        @include('user.donations.partials.impact')

        {{-- FAQ --}}
        @include('user.donations.partials.faq')

    </div>

@endsection

@push('scripts')
    @vite('resources/js/user/donations/index.js')
@endpush