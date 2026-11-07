@extends('layouts.admin')
@section('title', 'Thêm hạng khách hàng')
@section('page_title', 'Quản lý hạng khách hàng')
@section('content')
    @include('admin.hang_khach_hang._form', ['title' => 'Thêm hạng khách hàng', 'action' => route('admin.hang.store'), 'method' => 'POST', 'submitLabel' => 'Thêm hạng'])
@endsection
