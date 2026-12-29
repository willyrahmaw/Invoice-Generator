@extends('errors.layout')

@section('code', '500')
@section('title', 'Terjadi Gangguan pada Server')
@section('image', asset('images/errors/500.jpg'))
@section('message', 'Maaf, sistem mengalami kendala tak terduga saat memproses permintaan Anda. Silakan coba beberapa saat lagi.')
