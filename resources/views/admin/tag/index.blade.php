@extends('layouts.admin')

@section('title', 'Quản lý tag')
@section('page_title', 'Quản lý phim')

@push('styles')
<style>
    .tag-page {
        width: min(700px, calc(100vw - 205px));
        margin: 0 auto;
    }
    .tag-tabs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 44px;
        margin: 0 auto 8px;
    }
    .tag-tab {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 47px;
        border-radius: 19px;
        background: #d6d6d6;
        color: #000;
        font-weight: 800;
        text-decoration: none;
    }
    .tag-tab.active { background: #838383; }
    .add-wrap {
        width: 232px;
        margin-left: 12px;
        min-height: 43px;
    }
    .add-toggle,
    .add-form {
        width: 232px;
        height: 40px;
        border: 1px solid #111;
        border-radius: 9px;
        background: #fff;
    }
    .add-toggle {
        cursor: pointer;
        font-size: 15px;
        font-weight: 800;
    }
    .add-form {
        display: none;
        align-items: center;
        overflow: hidden;
        animation: slide-open .18s ease-out;
    }
    .add-form.open { display: flex; }
    .add-form input {
        min-width: 0;
        flex: 1;
        height: 100%;
        padding: 0 11px;
        border: 0;
        outline: 0;
        font-size: 14px;
    }
    .add-form button {
        width: 74px;
        height: 34px;
        margin-right: 3px;
        border: 0;
        border-radius: 17px;
        background: #d9d9d9;
        font-weight: 800;
        cursor: pointer;
    }
    @keyframes slide-open {
        from { width: 120px; transform: translateX(74px); opacity: .5; }
        to { width: 232px; transform: translateX(0); opacity: 1; }
    }
    .tag-table-wrap {
        width: 100%;
        margin: 0 auto;
        border-top: 1px solid #dedede;
    }
    .list-title {
        margin: 24px 0 21px;
        text-align: center;
        font-size: 16px;
        font-weight: 700;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 16px;
        table-layout: fixed;
    }
    th, td {
        height: 41px;
        border-top: 1px solid #dedede;
        text-align: center;
        font-weight: 700;
    }
    th + th,
    td + td { border-left: 2px solid #ececec; }
    th:last-child,
    td:last-child { border-left: 0; }
    .table-line-bottom td { border-bottom: 1px solid #dedede; }
    .row-actions {
        left: 450px;
        display: flex;
        justify-content: center;
        gap: 12px;
    }
    .action-btn {
        min-width: 64px;
        height: 28px;
        border: 0;
        border-radius: 16px;
        color: #000;
        cursor: pointer;
        font-size: 14px;
    }
    .edit-btn { background: #ffb914; }
    .delete-btn { background: #ff1010; }
    .inline-edit {
        display: none;
        gap: 6px;
        justify-content: center;
        align-items: center;
    }
    .inline-edit.open { display: flex; }
    .inline-edit input {
        width: 145px;
        height: 28px;
        border: 1px solid #bdbdbd;
        border-radius: 6px;
        padding: 0 8px;
    }
    .save-btn {
        height: 28px;
        border: 0;
        border-radius: 14px;
        background: #d9d9d9;
        font-weight: 700;
        cursor: pointer;
    }
    .tag-name.is-editing { display: none; }
    .tag-blocked-alert {
        display: none;
    }
    .tag-blocked-backdrop {
        position: fixed;
        inset: 0;
        z-index: 80;
        display: grid;
        place-items: center;
        padding: 18px;
        background: rgba(15, 23, 42, .56);
    }
    .tag-blocked-modal {
        width: min(560px, 100%);
        overflow: hidden;
        border: 1px solid #fecaca;
        border-radius: 8px;
        background: #fff;
        color: #991b1b;
        box-shadow: 0 26px 70px rgba(15, 23, 42, .26);
    }
    .tag-blocked-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 16px 18px;
        border-bottom: 1px solid #fecaca;
        background: #fff1f2;
    }
    .tag-blocked-head h3 {
        margin: 0;
        font-size: 17px;
        font-weight: 900;
    }
    .tag-blocked-close {
        width: 36px;
        height: 36px;
        border: 0;
        border-radius: 8px;
        background: #fee2e2;
        color: #991b1b;
        font-size: 20px;
        font-weight: 900;
        cursor: pointer;
    }
    .tag-blocked-body {
        display: grid;
        gap: 12px;
        padding: 16px 18px 18px;
    }
    .tag-blocked-body p {
        margin: 0;
        color: #7f1d1d;
        font-weight: 800;
    }
    .tag-blocked-body > p,
    .tag-blocked-body > ul {
        display: none;
    }
    .tag-blocked-detail summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        cursor: pointer;
        list-style: none;
        color: #7f1d1d;
        font-weight: 900;
    }
    .tag-blocked-detail summary::-webkit-details-marker {
        display: none;
    }
    .tag-blocked-detail summary::after {
        content: ">";
        font-size: 18px;
        font-weight: 900;
    }
    .tag-blocked-detail[open] summary::after {
        content: "v";
    }
    .tag-blocked-detail .blocked-movie-list {
        margin-top: 12px;
    }
    .blocked-movie-list {
        display: grid;
        gap: 8px;
        margin: 0;
        padding: 0 0 0 18px;
    }
    .blocked-movie-list a {
        color: #7f1d1d;
        font-weight: 900;
        text-decoration: none;
    }
    .blocked-movie-list a:hover {
        text-decoration: underline;
    }
    .tag-confirm-backdrop {
        display: none;
    }
    .tag-confirm-backdrop.open {
        display: grid;
    }
    .tag-confirm-body {
        display: grid;
        gap: 12px;
        padding: 18px;
        color: #111827;
        font-weight: 800;
    }
    .tag-confirm-actions {
        display: flex;
        justify-content: flex-end;
        gap: 10px;
        padding: 0 18px 18px;
    }
</style>
@endpush

@section('content')
    <div class="tag-blocked-backdrop tag-confirm-backdrop" id="delete-tag-modal">
        <div class="tag-blocked-modal" role="dialog" aria-modal="true" aria-labelledby="delete-tag-title">
            <div class="tag-blocked-head">
                <h3 id="delete-tag-title">Xóa tag</h3>
                <button class="tag-blocked-close" type="button" data-cancel-delete-tag>×</button>
            </div>
            <div class="tag-confirm-body">
                <p id="delete-tag-message">Xóa tag này?</p>
            </div>
            <div class="tag-confirm-actions">
                <button class="btn" type="button" data-cancel-delete-tag>Hủy</button>
                <button class="btn btn-danger" type="button" id="confirm-delete-tag">OK</button>
            </div>
        </div>
    </div>

    @if (session('tag_delete_blocked'))
        @php($tagCanhBao = session('tag_delete_blocked'))
        <div class="tag-blocked-backdrop" id="tag-blocked-modal">
            <div class="tag-blocked-modal" role="dialog" aria-modal="true" aria-labelledby="tag-blocked-title">
                <div class="tag-blocked-head">
                    <h3 id="tag-blocked-title">Không thể xóa tag</h3>
                    <button class="tag-blocked-close" type="button" data-close-tag-blocked>×</button>
                </div>
                <div class="tag-blocked-body">
                    <details class="tag-blocked-detail">
                        <summary>
                            Không thể xóa tag "{{ $tagCanhBao['ten_tag'] }}" vì đang được gắn cho {{ $tagCanhBao['so_phim'] }} phim
                        </summary>
                        <ul class="blocked-movie-list">
                            @foreach ($tagCanhBao['phims'] as $phim)
                                <li>
                                    <a href="{{ $phim['url'] }}">{{ $phim['ten_phim'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </details>
                    <p>
                        Không thể xóa tag "{{ $tagCanhBao['ten_tag'] }}" vì đang được gắn cho {{ $tagCanhBao['so_phim'] }} phim.
                    </p>
                    <ul class="blocked-movie-list">
                        @foreach ($tagCanhBao['phims'] as $phim)
                            <li>
                                <a href="{{ $phim['url'] }}">{{ $phim['ten_phim'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
        <details class="tag-blocked-alert" open>
            <summary>
                Không thể xóa tag "{{ $tagCanhBao['ten_tag'] }}" vì đang được gắn cho {{ $tagCanhBao['so_phim'] }} phim
            </summary>
            <ul class="blocked-movie-list">
                @foreach ($tagCanhBao['phims'] as $phim)
                    <li>
                        <a href="{{ $phim['url'] }}">{{ $phim['ten_phim'] }}</a>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif

    <section class="tag-page">
        <div class="tag-tabs">
            @foreach ($loaiTags as $loai => $tenLoai)
                <a class="tag-tab {{ $loaiDangChon === $loai ? 'active' : '' }}"
                    href="{{ route('admin.tag.index', ['loai' => $loai]) }}">
                    {{ $tenLoai }}
                </a>
            @endforeach
        </div>

        <div class="add-wrap">
            <button class="add-toggle" type="button" id="show-add-form">
                Thêm {{ $loaiDangChon === 'the_loai' ? 'thể loại' : 'quốc gia' }}
            </button>
            <form class="add-form" id="add-tag-form" method="POST" action="{{ route('admin.tag.store') }}">
                @csrf
                <input type="hidden" name="loai" value="{{ $loaiDangChon }}">
                <input name="ten_tag" placeholder="Nhập tên {{ $loaiDangChon === 'the_loai' ? 'thể loại' : 'quốc gia' }}" required>
                <button type="submit">Thêm</button>
            </form>
        </div>

        <div class="tag-table-wrap">
            <div class="list-title">Danh sach tag</div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 74px;">ID</th>
                        <th>Tag {{ $loaiDangChon === 'the_loai' ? 'thể loại' : 'quốc gia' }}</th>
                        <th style="width: 190px;">Ngày thêm</th>
                        <th style="width: 170px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tags as $tag)
                        <tr class="{{ $loop->last ? 'table-line-bottom' : '' }}">
                            <td>{{ $tag->id }}</td>
                            <td>
                                <span class="tag-name" data-name="{{ $tag->id }}">{{ $tag->ten_tag }}</span>
                                <form class="inline-edit" data-edit="{{ $tag->id }}" method="POST" action="{{ route('admin.tag.update', $tag) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="loai" value="{{ $loaiDangChon }}">
                                    <input name="ten_tag" value="{{ $tag->ten_tag }}" required>
                                    <button class="save-btn" type="submit">Lưu</button>
                                </form>
                            </td>
                            <td>
                                {{ $tag->created_at?->format('d/m/Y H:i') }}
                            </td>
                            <td>
                                <span class="row-actions">
                                    <button class="action-btn edit-btn" type="button" data-toggle-edit="{{ $tag->id }}">Sửa</button>
                                    <form class="tag-delete-form" method="POST" action="{{ route('admin.tag.destroy', $tag) }}" data-tag-name="{{ $tag->ten_tag }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="action-btn delete-btn" type="submit">Xóa</button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">Chưa có tag nào</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    const showAddButton = document.getElementById('show-add-form');
    const addForm = document.getElementById('add-tag-form');
    const tagBlockedModal = document.getElementById('tag-blocked-modal');
    const deleteTagModal = document.getElementById('delete-tag-modal');
    const deleteTagMessage = document.getElementById('delete-tag-message');
    const confirmDeleteTagButton = document.getElementById('confirm-delete-tag');
    let pendingDeleteTagForm = null;

    function closeTagBlockedModal() {
        tagBlockedModal?.remove();
    }

    document.querySelectorAll('[data-close-tag-blocked]').forEach((button) => {
        button.addEventListener('click', closeTagBlockedModal);
    });

    tagBlockedModal?.addEventListener('click', (event) => {
        if (event.target === tagBlockedModal) {
            closeTagBlockedModal();
        }
    });

    function closeDeleteTagModal() {
        pendingDeleteTagForm = null;
        deleteTagModal?.classList.remove('open');
    }

    document.querySelectorAll('[data-cancel-delete-tag]').forEach((button) => {
        button.addEventListener('click', closeDeleteTagModal);
    });

    deleteTagModal?.addEventListener('click', (event) => {
        if (event.target === deleteTagModal) {
            closeDeleteTagModal();
        }
    });

    document.querySelectorAll('.tag-delete-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            pendingDeleteTagForm = form;
            const tagName = form.dataset.tagName || 'tag này';
            deleteTagMessage.textContent = `Xóa tag "${tagName}"?`;
            deleteTagModal?.classList.add('open');
        });
    });

    confirmDeleteTagButton?.addEventListener('click', () => {
        if (!pendingDeleteTagForm) {
            return;
        }

        const form = pendingDeleteTagForm;
        pendingDeleteTagForm = null;
        form.submit();
    });

    showAddButton?.addEventListener('click', () => {
        showAddButton.style.display = 'none';
        addForm.classList.add('open');
        addForm.querySelector('input[name="ten_tag"]').focus();
    });

    document.querySelectorAll('[data-toggle-edit]').forEach((button) => {
        button.addEventListener('click', () => {
            const id = button.dataset.toggleEdit;
            document.querySelector(`[data-name="${id}"]`)?.classList.add('is-editing');
            document.querySelector(`[data-edit="${id}"]`)?.classList.add('open');
        });
    });
</script>
@endpush
