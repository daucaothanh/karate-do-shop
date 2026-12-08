<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Xác nhận email - {{ config('app.name') }}</title>
</head>
<body style="margin:0;background:#f4f6f9;font-family:Arial,sans-serif;color:#243247;">
    <div style="max-width:560px;margin:32px auto;padding:32px;background:#fff;border:1px solid #e5eaf0;border-radius:12px;">
        @if ($confirmed)
            <h1 style="margin-top:0;color:#198754;">Đã xác nhận thành công</h1>
            <p>Cảm ơn <strong>{{ $employee->name }}</strong>. Quản trị viên đã được thông báo rằng bạn nhận được email chào mừng.</p>
        @else
            <h1 style="margin-top:0;color:#243247;">Xác nhận đã nhận email</h1>
            <p>Nhấn nút bên dưới để báo với quản trị viên rằng bạn, <strong>{{ $employee->name }}</strong>, đã nhận được email chào mừng.</p>
            <form method="POST" action="{{ $confirmationUrl }}">
                @csrf
                <button type="submit" style="display:inline-block;padding:12px 20px;background:#198754;color:#fff;border:0;border-radius:6px;font-size:15px;cursor:pointer;">
                    Gửi xác nhận cho quản trị viên
                </button>
            </form>
        @endif
    </div>
</body>
</html>
