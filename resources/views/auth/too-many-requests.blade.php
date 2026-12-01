@extends('layouts.auth')

@section('content')
    <h1 class="font-display text-xl text-charcoal">Terlalu Banyak Percobaan</h1>
    <p class="mt-2 text-sm leading-7 text-stone-500" role="alert">Terlalu banyak percobaan login. Tunggu {{ $seconds }} detik sebelum mencoba lagi.</p>
    <p class="mt-1 text-xs text-stone-400">Untuk keamanan akun, percobaan masuk dibatasi selama beberapa menit.</p>

    <a href="{{ route('login') }}" class="mt-6 inline-block w-full border border-stone-300 px-4 py-3 text-center text-sm font-semibold text-stone-600 hover:bg-stone-50">Kembali ke halaman masuk</a>
@endsection
