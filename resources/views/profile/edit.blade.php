@extends('layouts.user')

@section('body_class', 'account-page account-ledger')

@section('tieu_de', 'Tài khoản')

@php
    $avatarUrl = $user->avatarUrl();
    $avatarX = old('avatar_position_x', $user->avatar_position_x ?? 50);
    $avatarY = old('avatar_position_y', $user->avatar_position_y ?? 50);
    $avatarScale = max(110, (int) old('avatar_scale', $user->avatar_scale ?? 110));
@endphp

@section('noi_dung')
    <div class="profile-content">
        <div class="catalog-heading"><h2>Thông tin tài khoản</h2><span>Quản lý thông tin cá nhân</span></div>
        <section id="account-info" class="profile-card">
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
                @csrf
                @method('patch')

                <div class="profile-form-grid">
                    <div>
                        <div class="profile-grid">
                            <div class="profile-field">
                                <label for="username">Tên tài khoản</label>
                                <input id="username" type="text" value="{{ $user->username ?? $user->name }}" readonly>
                            </div>

                            <div class="profile-field">
                                <label for="name">Tên khách hàng</label>
                                <input id="name" name="name" type="text" value="{{ old('name', $user->name ?: ($user->username ?? '')) }}" required autocomplete="name">
                                @error('name')
                                    <div class="profile-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="profile-field">
                                <label for="email">Email</label>
                                @include('profile.partials.private-contact', ['field' => 'email', 'type' => 'email', 'label' => 'email', 'value' => old('email', $user->email)])
                                @error('email')
                                    <div class="profile-error">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="profile-field">
                                <label for="so_dien_thoai">Số điện thoại</label>
                                @include('profile.partials.private-contact', ['field' => 'so_dien_thoai', 'type' => 'tel', 'label' => 'số điện thoại', 'value' => old('so_dien_thoai', $user->so_dien_thoai)])
                                @error('so_dien_thoai')
                                    <div class="profile-error">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>

                        <div class="profile-actions">
                            <button class="btn btn-primary" type="submit">Cập nhật</button>
                            <button class="btn" id="bank-link-open" type="button" aria-haspopup="dialog" aria-controls="bank-link-dialog">
                                {{ $bankLink?->bank_name ? 'Đổi ngân hàng / ví điện tử' : 'Cài đặt ngân hàng / ví điện tử' }}
                            </button>
                            @if (session('status') === 'profile-updated')
                                <span class="profile-saved">Đã cập nhật.</span>
                            @endif
                        </div>
                        <p id="bank-link-summary" class="bank-link-summary" role="status" @if (! $bankLink?->bank_name) hidden @endif>
                            @if ($bankLink?->bank_name)
                                Đã liên kết demo · {{ $bankLink->bank_name }} · {{ $bankLink->maskedAccountNumber() }}
                            @endif
                        </p>
                    </div>

                    <div class="avatar-uploader">
                        <div class="avatar-preview">
                            @if ($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="" style="object-position: {{ $avatarX }}% {{ $avatarY }}%; transform: scale({{ $avatarScale / 100 }}); transform-origin: center;">
                            @else
                                <div class="account-avatar-icon"></div>
                            @endif
                        </div>
                        <label class="avatar-button" for="avatar">Chọn ảnh đại diện</label>
                        @if ($avatarUrl)
                            <button id="avatar-crop-open" class="avatar-button avatar-button-secondary" type="button">Căn chỉnh ảnh</button>
                        @endif
                        <input id="avatar" name="avatar" type="file" accept="image/*">
                        <input id="avatar_position_x" name="avatar_position_x" type="hidden" value="{{ $avatarX }}">
                        <input id="avatar_position_y" name="avatar_position_y" type="hidden" value="{{ $avatarY }}">
                        <input id="avatar_scale" name="avatar_scale" type="hidden" value="{{ $avatarScale }}">
                        <div class="avatar-adjust">
                            <label>
                                Căn ngang
                                <input id="avatar_x_slider" type="range" min="0" max="100" value="{{ $avatarX }}">
                            </label>
                            <label>
                                Căn dọc
                                <input id="avatar_y_slider" type="range" min="0" max="100" value="{{ $avatarY }}">
                            </label>
                        </div>
                        <p id="avatar-file-name" class="avatar-file-name"></p>
                        @error('avatar')
                            <div class="profile-error">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </form>
        </section>

        <section id="password-form" class="profile-card password-card {{ $errors->updatePassword->any() || session('status') === 'password-updated' ? 'is-visible' : '' }}">
            <h2>Đổi mật khẩu</h2>
            <p class="muted">Dùng mật khẩu đủ dài để bảo vệ tài khoản đặt vé.</p>

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                @method('put')

                <div class="profile-grid">
                    <div class="profile-field">
                        <label for="update_password_current_password">Mật khẩu hiện tại</label>
                        <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password">
                        @foreach ($errors->updatePassword->get('current_password') as $message)
                            <div class="profile-error">{{ $message }}</div>
                        @endforeach
                    </div>

                    <div class="profile-field">
                        <label for="update_password_password">Mật khẩu mới</label>
                        <input id="update_password_password" name="password" type="password" autocomplete="new-password">
                        @foreach ($errors->updatePassword->get('password') as $message)
                            <div class="profile-error">{{ $message }}</div>
                        @endforeach
                    </div>

                    <div class="profile-field">
                        <label for="update_password_password_confirmation">Nhập lại mật khẩu mới</label>
                        <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
                        @foreach ($errors->updatePassword->get('password_confirmation') as $message)
                            <div class="profile-error">{{ $message }}</div>
                        @endforeach
                    </div>
                </div>

                <div class="profile-actions">
                    <button class="btn btn-primary" type="submit">Cập nhật mật khẩu</button>
                    @if (session('status') === 'password-updated')
                        <span class="profile-saved">Đã cập nhật.</span>
                    @endif
                </div>
            </form>
        </section>

    </div>

    @include('profile.partials.bank-link')

    <div id="avatar-crop-modal" class="crop-modal" aria-hidden="true">
        <div class="crop-dialog" role="dialog" aria-modal="true" aria-labelledby="avatar-crop-title">
            <div class="crop-head">
                <h3 id="avatar-crop-title">Chọn ảnh đại diện</h3>
                <button id="avatar-crop-close" class="crop-close" type="button" aria-label="Đóng">×</button>
            </div>
            <div class="crop-body">
                <div id="crop-stage" class="crop-stage">
                    @if ($avatarUrl)
                        <img id="crop-image" src="{{ $avatarUrl }}" alt="" style="object-position: {{ $avatarX }}% {{ $avatarY }}%; transform: scale({{ $avatarScale / 100 }}); transform-origin: center;">
                    @else
                        <div class="account-avatar-icon"></div>
                    @endif
                </div>
                <div class="crop-zoom">
                    <span>-</span>
                    <input id="avatar_scale_slider" type="range" min="110" max="300" value="{{ max(110, (int) $avatarScale) }}">
                    <span>+</span>
                </div>
            </div>
            <div class="crop-foot">
                <button id="avatar-crop-cancel" class="btn" type="button">Hủy</button>
                <button id="avatar-crop-save" class="btn btn-primary" type="button">Cập nhật</button>
            </div>
        </div>
    </div>
@endsection
