@extends('layouts.user')

@section('body_class', 'flow-page support-page')

@section('tieu_de', $tieuDe)

@section('noi_dung')
    <section class="panel support-heading">
        <span class="page-eyebrow">CINEVIET LUÔN SẴN SÀNG</span>
        <h1 style="margin-top:0">{{ $tieuDe }}</h1>
        <p class="muted">{{ $noiDung }}</p>
        <div class="actions">
            <a class="btn btn-primary" href="{{ url('/lich-chieu') }}">Xem lịch chiếu</a>
            <a class="btn" href="{{ url('/phim') }}">Danh sách phim</a>
        </div>
    </section>
    <div class="support-grid">
        <section class="panel">
            <h2>Đặt vé trong vài bước</h2>
            <ol class="cinema-guide">
                <li>Chọn phim, rạp và suất chiếu phù hợp.</li>
                <li>Chọn ghế, thêm combo nếu bạn muốn.</li>
                <li>Kiểm tra thông tin, thanh toán và nhận vé QR.</li>
            </ol>
            <a class="btn btn-primary" href="{{ route('lichchieu.danh_sach') }}">Tìm suất chiếu →</a>
        </section>
        <section class="panel support-faq">
            <h2>Bạn cần hỗ trợ gì?</h2>
            <details open><summary>Tôi xem lại vé ở đâu?</summary><p>Đăng nhập rồi mở “Vé của tôi” trong menu tài khoản. Nếu mua với tư cách khách vãng lai, hãy lưu mã QR ở trang kết quả và kiểm tra email đã nhập khi thanh toán.</p></details>
            <details><summary>Vì sao không thể tiếp tục thanh toán?</summary><p>Ghế chỉ được giữ trong một khoảng thời gian. Khi hết hạn hoặc suất chiếu ngừng bán online, bạn cần chọn lại suất và ghế còn trống.</p></details>
            <details><summary>Tôi có thể hủy vé không?</summary><p>Vé chưa soát có thể hủy trước giờ chiếu ít nhất 2 tiếng. Với vé đã thanh toán, nhân viên cần xem xét hoàn tiền; hệ thống không hoàn tiền tự động.</p></details>
            <details><summary>Đã trừ tiền nhưng chưa thấy vé?</summary><p>Kiểm tra “Vé của tôi”, lịch sử giao dịch và email. Nếu trạng thái chưa cập nhật, giữ lại mã đơn cùng thông tin giao dịch để nhân viên rạp hỗ trợ.</p></details>
        </section>
    </div>
@endsection
