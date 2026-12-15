@extends('errors.layout')
@section('code', '419')
@section('title', 'Sesi Halaman Kedaluwarsa')
@section('message', $message ?? 'Sesi formulir Anda telah berakhir karena terlalu lama tidak aktif. Silakan kembali, muat ulang halaman, lalu kirim ulang data Anda.')
