@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Halaman Kedaluwarsa')
@section('image', asset('images/errors/419.jpg'))
@section('message', 'Halaman ini sudah terlalu lama terbuka sehingga sesi keamanannya berakhir. Muat ulang halaman untuk melanjutkan aktivitas Anda.')

@section('primary_action')
    <button
        type="button"
        onclick="window.location.reload()"
        class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-[10px] bg-[#1D4ED8] text-white text-sm font-semibold hover:bg-[#1E40AF] transition-colors cursor-pointer"
    >
        Muat Ulang Halaman
    </button>
@endsection
