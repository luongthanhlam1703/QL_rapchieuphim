@extends('layouts.staff')

@section('tieu_de', 'Dashboard Nhan vien dich vu')

@section('noi_dung')
    <div class="panel">
        <span class="badge">Bap nuoc</span>
        <h2>Chuc nang cua Nhan vien dich vu</h2>
        <p class="muted">Xu ly combo bap nuoc cho ca don truc tiep va online.</p>
    </div>
    <div class="grid">
        <div class="task"><h3>Danh sach combo can chuan bi</h3><p>Xem combo theo suat chieu va thoi gian.</p></div>
        <div class="task"><h3>Giao combo</h3><p>Xac nhan giao combo khi khach dua ma ve/QR.</p></div>
    </div>
@endsection
