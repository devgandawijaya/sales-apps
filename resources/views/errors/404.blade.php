@extends('errors.layout')
@section('code', '404')
@section('title', 'Data atau Halaman Tidak Ditemukan')
@section('message', $message ?? 'Halaman atau data yang Anda cari tidak tersedia atau sudah dihapus dari sistem.')
