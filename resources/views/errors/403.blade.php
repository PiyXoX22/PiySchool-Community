{{--
    403 Forbidden Error Page
    Purpose: Displayed when an authenticated or guest user lacks the required role, permission,
             or credentials to access the requested page.
    Key layout & sections:
      - Extends errors.layout (shared error page shell).
      - Defines 'title', 'code', 'message', and 'description' sections.
    Main user actions:
      - Uses the navigation/back buttons provided by errors.layout.
--}}
@extends('errors.layout')

{{-- Page Title & HTTP Status Code --}}
@section('title', 'Akses Ditolak')
@section('code', '403')

{{-- Error Headline & User-Friendly Explanation --}}
@section('message', 'Akses Dilarang!')
@section('description', 'Anda tidak memiliki hak akses atau kredensial yang cukup untuk membuka halaman ini. Dilarang menerobos masuk secara paksa.')