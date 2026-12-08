<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nhân viên đã nhận email</title>
</head>
<body style="font-family:Arial,sans-serif;color:#243247;">
    <h2>Nhân viên đã xác nhận nhận được email chào mừng</h2>
    <p><strong>Họ tên:</strong> {{ $employee->name }}</p>
    <p><strong>Email:</strong> {{ $employee->email }}</p>
    <p><strong>Cửa hàng:</strong> {{ $shopName }}</p>
</body>
</html>
