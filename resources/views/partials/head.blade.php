{{-- Bagian <head> yang dipakai bersama oleh layouts.app, layouts.admin, dan layouts.auth. --}}
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="url-keranjang" content="{{ url('/keranjang') }}">
<title>{{ $title ? $title.' - ' : '' }}{{ config('app.name') }}</title>
@include('partials.meta-brand', ['title' => $title])
@include('partials.theme-script')
@vite(['resources/css/app.css', 'resources/js/app.js'])
