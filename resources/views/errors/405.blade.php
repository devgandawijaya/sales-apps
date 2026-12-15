@extends('errors.layout')
@section('code', '405')
@section('title', 'Permintaan Tidak Didukung')
@section('message', $message ?? 'Tindakan ini hanya dapat dilakukan melalui tombol atau formulir resmi di dalam aplikasi.')
