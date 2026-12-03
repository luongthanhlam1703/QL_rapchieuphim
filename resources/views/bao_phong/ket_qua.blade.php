@extends('layouts.user')
@section('tieu_de', 'Kết quả thanh toán bao phòng')
@section('noi_dung')
    <section class="panel">
        <h1>{{ $daThu ? 'Đã ghi nhận thanh toán' : 'Kiểm tra kết quả thanh toán' }}</h1>
        <p>Mở lại đường dẫn đơn bao phòng trong email hoặc tab đặt phòng để xem trạng thái và biên lai.</p>
    </section>
@endsection
