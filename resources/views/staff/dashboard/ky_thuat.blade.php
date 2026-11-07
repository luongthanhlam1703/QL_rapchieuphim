@extends('layouts.staff')

@section('tieu_de', 'Dashboard Ky thuat vien')

@section('noi_dung')
    <div class="panel">
        <span class="badge">Tinh trang phong</span>
        <h2>Chuc nang cua Ky thuat vien</h2>
        <p class="muted">Theo doi va bao cao su co phong chieu trong pham vi phu trach.</p>
    </div>
    <div class="grid">
        <div class="task"><h3>Kiem tra phong</h3><p>Kiem tra ghe, may chieu, am thanh va thiet bi phong.</p></div>
        <div class="task"><h3>Bao su co</h3><p>Danh dau phong co truc trac va ghi chu noi dung hong.</p></div>
        <div class="task"><h3>Da sua xong</h3><p>Danh dau phong da sua xong de Quan ly xac nhan mo lai.</p></div>
    </div>
@endsection
