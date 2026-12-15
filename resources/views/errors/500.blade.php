@extends('errors.layout')
@section('code', '500')
@section('title', 'Terjadi Kendala Sementara')
@section('message', $message ?? 'Maaf, terjadi kendala saat memproses permintaan Anda. Tim kami telah mencatat kejadian ini. Silakan coba beberapa saat lagi.')
