@extends('layouts.admin')
@section('title', 'Thêm mã giảm giá')
@section('page_title', 'Quản lý mã giảm giá')
@section('content')
    @include('admin.ve_giam_gia._form', ['title' => 'Thêm mã giảm giá', 'action' => route('admin.magiamgia.store'), 'method' => 'POST', 'submitLabel' => 'Thêm mã'])
@endsection
