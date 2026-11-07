@extends('layouts.admin')
@section('title', 'Sửa hạng khách hàng')
@section('page_title', 'Quản lý hạng khách hàng')
@section('content')
    @include('admin.hang_khach_hang._form', ['title' => 'Sửa hạng khách hàng', 'action' => route('admin.hang.update', $hang), 'method' => 'PUT', 'submitLabel' => 'Lưu thay đổi'])
@endsection
