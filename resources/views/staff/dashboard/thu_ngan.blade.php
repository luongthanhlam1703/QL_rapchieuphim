@extends('layouts.staff')

@section('tieu_de', 'Dashboard Thu ngan')

@section('noi_dung')
    <div class="panel">
        <span class="badge">Thanh toan tai quay</span>
        <h2>Chuc nang cua Thu ngan</h2>
        <p class="muted">Thu ngan xu ly thanh toan truc tiep va tra soat don online khi co su co.</p>
    </div>
    <div class="grid">
        <div class="task"><h3>Don cho thanh toan</h3><p>Nhan don tu nhan vien ban ve va xac nhan tong tien.</p></div>
        <div class="task"><h3>Xac nhan thanh toan</h3><p>Thu tien mat/quet the tai quay, sinh ve sau khi thanh toan.</p></div>
        <div class="task"><h3>Tra soat online</h3><p>Tim giao dich online loi de ho tro khach.</p></div>
    </div>
@endsection
