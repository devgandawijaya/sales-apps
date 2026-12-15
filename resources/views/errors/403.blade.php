@extends('errors.layout')
@section('code', '403')
@section('title', 'Akses Ditolak')
@section('message', $message ?? ($exception?->getMessage() ?: 'Anda tidak memiliki izin untuk membuka halaman atau menjalankan tindakan ini.'))
