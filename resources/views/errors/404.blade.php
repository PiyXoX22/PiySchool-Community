{{--
    404 Not Found Error Page
    Purpose: Displayed when the requested route or resource has been moved, deleted, or does not exist.
    Key layout & sections:
      - Extends errors.layout (shared error page shell).
      - Defines 'title', 'code', 'message', and 'description' sections.
    Main user actions:
      - Uses the navigation/back buttons provided by errors.layout.
--}}
@extends('errors.layout')

{{-- Page Title & HTTP Status Code --}}
@section('title', 'Halaman Tidak Ditemukan')
@section('code', '404')

{{-- Error Headline & User-Friendly Explanation --}}
@section('message', 'Aduh! Kesasar ya?')
@section('description', 'Halaman yang Anda tuju sepertinya sudah dipindahkan, dihapus, atau memang tidak pernah ada. Coba periksa kembali URL Anda.')