@extends('errors.layout')
@section('code', '419')
@section('title', 'Sesi sudah habis')
@section('message', 'Demi keamanan, sesi kamu berakhir. Silakan masuk lagi untuk melanjutkan.')
@section('actions')
    <a class="primary" href="/login">Masuk lagi</a>
@endsection
