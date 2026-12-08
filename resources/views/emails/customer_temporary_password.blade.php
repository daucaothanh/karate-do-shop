<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mật khẩu tạm thời</title>
</head>
<body style="margin:0;background:#f4f6f9;font-family:Arial,sans-serif;color:#243247;">
    <div style="max-width:640px;margin:32px auto;padding:32px;background:#fff;border:1px solid #e5eaf0;border-radius:12px;">
        <h1 style="margin-top:0;color:#c62828;">Mật khẩu tạm thời</h1>
        <p>Xin chào <strong>{{ $user->name }}</strong>,</p>
        <p>Đây là mật khẩu tạm thời cho tài khoản của bạn:</p>
        <p style="font-size:22px;font-weight:bold;letter-spacing:1px;">{{ $temporaryPassword }}</p>
        <p>
            <a href="{{ $loginUrl }}" style="display:inline-block;padding:12px 20px;background:#c62828;color:#fff;text-decoration:none;border-radius:6px;">
                Đăng nhập ngay
            </a>
        </p>
        <p><strong>Vui lòng đổi mật khẩu ngay sau khi đăng nhập.</strong></p>
        <p>Trân trọng,<br>Karate Do</p>
    </div>
</body>
</html>
