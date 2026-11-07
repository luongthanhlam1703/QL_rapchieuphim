<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chào mừng nhân viên</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background: #111827;
            color: #111827;
            font-family: Arial, sans-serif;
        }
        .welcome-card {
            width: min(520px, 100%);
            padding: 28px;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            background: #fff;
            box-shadow: 0 26px 70px rgba(0, 0, 0, .26);
        }
        .eyebrow {
            display: inline-flex;
            padding: 6px 10px;
            border-radius: 999px;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 13px;
            font-weight: 800;
        }
        h1 {
            margin: 16px 0 8px;
            font-size: 28px;
            line-height: 1.2;
        }
        p {
            margin: 0;
            color: #64748b;
            line-height: 1.5;
            font-weight: 700;
        }
        .actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 22px;
        }
        button {
            min-height: 42px;
            padding: 9px 18px;
            border: 0;
            border-radius: 8px;
            background: #f5b301;
            color: #111827;
            font-weight: 900;
            cursor: pointer;
        }
        .logout {
            background: #eef2f7;
        }
    </style>
</head>
<body>
    <main class="welcome-card">
        <span class="eyebrow">{{ auth('staff')->user()->ho_ten }}</span>
        <h1>Hello {{ $tenVaiTro }}</h1>
        <p>Đăng nhập thành công. Bấm tiếp tục để vào giao diện đúng theo vai trò hiện tại.</p>

        <div class="actions">
            <form method="POST" action="{{ route('staff.continue') }}">
                @csrf
                <button type="submit">TIẾP TỤC</button>
            </form>
            <form method="POST" action="{{ route('staff.logout') }}">
                @csrf
                <button class="logout" type="submit">Đăng xuất</button>
            </form>
        </div>
    </main>
</body>
</html>
