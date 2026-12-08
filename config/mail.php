<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Trình gửi thư mặc định
    |--------------------------------------------------------------------------
    |
    | Tùy chọn này xác định trình gửi thư mặc định dùng để gửi email từ ứng dụng.
    | Bạn có thể cấu hình và sử dụng các trình gửi thư khác khi cần,
    | nhưng trình gửi thư này sẽ được dùng mặc định.
    |
    */

    'default' => env('MAIL_MAILER', 'smtp'),

    /*
    |--------------------------------------------------------------------------
    | Cấu hình trình gửi thư
    |--------------------------------------------------------------------------
    |
    | Tại đây, bạn có thể cấu hình các trình gửi thư mà ứng dụng sử dụng
    | cùng với các thiết lập tương ứng. Một số cấu hình mẫu đã được chuẩn bị;
    | bạn có thể bổ sung cấu hình khác tùy theo nhu cầu của ứng dụng.
    |
    | Laravel hỗ trợ nhiều trình vận chuyển thư để gửi email.
    | Hãy chỉ định trình vận chuyển sẽ dùng cho từng cấu hình bên dưới.
    | Bạn có thể bổ sung trình gửi thư khác khi cần.
    |
    | Các trình vận chuyển được hỗ trợ: "smtp", "sendmail", "mailgun", "ses",
    |                                 "postmark", "log", "array", "failover"
    |
    */

    'mailers' => [
        'smtp' => [
            'transport' => 'smtp',
            'host' => env('MAIL_HOST', 'smtp.mailgun.org'),
            'port' => env('MAIL_PORT', 587),
            'encryption' => env('MAIL_ENCRYPTION', 'tls'),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => null,
            'local_domain' => env('MAIL_EHLO_DOMAIN'),
        ],

        'ses' => [
            'transport' => 'ses',
        ],

        'mailgun' => [
            'transport' => 'mailgun',
        ],

        'postmark' => [
            'transport' => 'postmark',
        ],

        'sendmail' => [
            'transport' => 'sendmail',
            'path' => env('MAIL_SENDMAIL_PATH', '/usr/sbin/sendmail -bs -i'),
        ],

        'log' => [
            'transport' => 'log',
            'channel' => env('MAIL_LOG_CHANNEL'),
        ],

        'array' => [
            'transport' => 'array',
        ],

        'failover' => [
            'transport' => 'failover',
            'mailers' => [
                'smtp',
                'log',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Địa chỉ người gửi mặc định
    |--------------------------------------------------------------------------
    |
    | Bạn có thể đặt cùng một địa chỉ gửi cho tất cả email của ứng dụng.
    | Tại đây, hãy khai báo tên và địa chỉ sẽ được dùng làm người gửi
    | cho toàn bộ email được gửi từ ứng dụng.
    |
    */

    'from' => [
        'address' => env('MAIL_FROM_ADDRESS', 'hello@example.com'),
        'name' => env('MAIL_FROM_NAME', 'Example'),
    ],

    'admin_notification_address' => env('ADMIN_NOTIFICATION_EMAIL', 'thanh_2251220276@dau.edu.vn'),

    /*
    |--------------------------------------------------------------------------
    | Cài đặt email Markdown
    |--------------------------------------------------------------------------
    |
    | Nếu sử dụng Markdown để tạo nội dung email, bạn có thể cấu hình giao diện
    | và đường dẫn thành phần tại đây để tùy chỉnh thiết kế email.
    | Hoặc bạn có thể giữ nguyên các thiết lập mặc định của Laravel.
    |
    */

    'markdown' => [
        'theme' => 'default',

        'paths' => [
            resource_path('views/vendor/mail'),
        ],
    ],

];
