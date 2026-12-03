@extends('layouts.user')
@section('tieu_de', 'Đơn bao phòng của tôi')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/bao-phong.css') }}">
@endpush
@section('noi_dung')
    <div class="bao-phong">
        <section class="panel">
            <h1>Đơn bao phòng của tôi</h1>
            <p><a href="{{ route('baophong.create') }}">Đặt bao phòng chiếu</a></p>
            @forelse ($dons as $don)
                <article class="thu">
                    <h2><a href="{{ $don->urlKhach() }}">{{ $don->ma_don }} · {{ $don->chiNhanh->ten_chi_nhanh }}</a></h2>
                    <p>{{ $don->trangThaiHienThi() }} · {{ ($don->bat_dau ?? $don->mong_muon_bat_dau)->format('d/m/Y H:i') }}</p>
                </article>
            @empty
                <p>Bạn chưa có đơn bao phòng.</p>
            @endforelse
            {{ $dons->links() }}
        </section>
    </div>
@endsection
