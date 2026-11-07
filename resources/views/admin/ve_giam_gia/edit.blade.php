@extends('layouts.admin')
@section('title', 'Sửa mã giảm giá')
@section('page_title', 'Quản lý mã giảm giá')
@section('content')
    @include('admin.ve_giam_gia._form', ['title' => 'Sửa mã giảm giá', 'action' => route('admin.magiamgia.update', $maGiamGia), 'method' => 'PUT', 'submitLabel' => 'Lưu thay đổi'])
@endsection
