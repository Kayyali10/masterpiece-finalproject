@extends('user.layouts.app')
@section('content')
<div class="site-container st-page">
    <nav aria-label="مسار التنقل" class="st-crumb"><a href="{{ route('user.home') }}">الرئيسية</a> / <a href="{{ route('user.store.index') }}">المتجر</a> @yield('crumb')</nav>
    @yield('store')
</div>
@endsection
@push('scripts')
    @vite('resources/js/user/store/'.$module.'.js')
@endpush
