<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Chào mừng bạn gia nhập {{ $shopName }}</title>
</head>
<body style="margin:0;background:#f4f6f9;font-family:Arial,sans-serif;color:#243247;">
    <div style="max-width:640px;margin:32px auto;padding:32px;background:#fff;border:1px solid #e5eaf0;border-radius:12px;">
        <h1 style="margin-top:0;color:#c62828;">Chào mừng bạn gia nhập {{ $shopName }}!</h1>
        <p>Xin chào <strong>{{ $employee->name }}</strong>,</p>
        <p>Tài khoản nhân viên của bạn đã được tạo. Rất vui được chào đón bạn trở thành thành viên của cửa hàng.</p>

        <h2 style="font-size:18px;">Thông tin đăng nhập</h2>
        <p><strong>Email:</strong> {{ $employee->email }}</p>
        <p><strong>Mật khẩu ban đầu:</strong> {{ $temporaryPassword }}</p>
        <p><strong>Vai trò:</strong> Nhân viên bán hàng</p>
        @if ($employee->defaultShift)
            <p><strong>Ca làm việc:</strong> {{ $employee->defaultShift->name }}</p>
        @endif

        <h2 style="font-size:18px;">Quyền được cấp</h2>
        @if (count($permissions))
            <ul>
                @foreach ($permissions as $permission)
                    <li>{{ $permission }}</li>
                @endforeach
            </ul>
        @else
            <p>Tài khoản chưa được cấp quyền quản lý bổ sung.</p>
        @endif
        <p>Quyền chấm công và duyệt đơn hàng phụ thuộc vào ca làm việc được phân công.</p>
        <p style="margin:24px 0;">
            <a href="{{ $loginUrl }}" style="display:inline-block;margin:0 8px 8px 0;padding:12px 20px;background:#c62828;color:#fff;text-decoration:none;border-radius:6px;">
                Đăng nhập hệ thống
            </a>
            <a href="{{ $confirmationUrl }}" style="display:inline-block;margin:0 8px 8px 0;padding:12px 20px;background:#198754;color:#fff;text-decoration:none;border-radius:6px;">
                Xác nhận đã nhận email
            </a>
        </p>
        <p><strong>Vui lòng đổi mật khẩu ngay sau lần đăng nhập đầu tiên và không chia sẻ thông tin tài khoản.</strong></p>
        <p>Trân trọng,<br>{{ $shopName }}</p>
    </div>
</body>
</html>
