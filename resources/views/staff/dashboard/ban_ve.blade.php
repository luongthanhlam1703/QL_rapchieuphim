@extends('layouts.staff')

@section('tieu_de', 'Dashboard Nhan vien ban ve')

@section('noi_dung')
    <div class="panel">
        <span class="badge">Ban ve truc tiep</span>
        <h2>Chuc nang cua Nhan vien ban ve</h2>
        <p class="muted">Nhan vien ban ve chi hoat dong o kenh truc tiep tai quay.</p>
    </div>
    <div class="grid">
        <div class="task"><h3>Tra cuu phim</h3><p>Tim phim va suat chieu theo yeu cau khach tai quay.</p></div>
        <div class="task"><h3>Chon ghe</h3><p>Hien so do ghe va chon ghe giup khach.</p></div>
        <div class="task"><h3>Tao don</h3><p>Tao don ve/combo va chuyen cho Thu ngan thanh toan.</p></div>
    </div>
@endsection
