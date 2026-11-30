{{--
    Page: HTTP 500 Internal Server Error Page
    Purpose: Displayed when an unexpected server-side exception or unhandled error occurs.
    Layout: Extends `errors.layout` and supplies the 500 error title, code, message, and description.
    User Actions: Navigate back to the previous page or return to the main dashboard using the layout action buttons.
--}}
@extends('errors.layout')

{{-- Error metadata passed into the shared error layout --}}
@section('title', 'Server Error')
@section('code', '500')
@section('message', 'Waduh, Server Tumbang!')
@section('description', 'Tenang saja, ini bukan salah Anda. Terjadi sedikit kepanikan pada server internal kami. Tim teknis PiySchool sedang dikerahkan.')