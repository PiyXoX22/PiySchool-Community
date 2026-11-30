{{--
    Page: HTTP 419 Session Expired Error Page
    Purpose: Displayed when a user's session has timed out or a CSRF token validation fails.
    Layout: Extends `errors.layout` and provides page-specific title, code, message, and description sections.
    User Actions: Prompted to reload/refresh the page or navigate back/home via the parent layout buttons.
--}}
@extends('errors.layout')

{{-- Error metadata passed into the shared error layout --}}
@section('title', 'Sesi Kedaluwarsa')
@section('code', '419')
@section('message', 'Sesi Anda Habis')
@section('description', 'Halaman ini telah kedaluwarsa karena Anda terlalu lama tidak beraktivitas atau masalah token CSRF. Silakan muat ulang (refresh) halaman.')