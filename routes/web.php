<?php

use Illuminate\Support\Facades\Route;

/*
| PHÂN BIỆT CÁC PHẦN TRONG ỨNG DỤNG
| - Frontend khách hàng: resources/views/clients và resources/views/layouts/khach_hang*.blade.php
| - Frontend quản trị: resources/views/admin và resources/views/layouts/quan_tri.blade.php
| - Backend: app/Http/Controllers, app/Models, app/Http/Middleware và database.
| File này là nơi nối URL với backend Controller; Controller sau đó trả về frontend View.
*/

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// ==================== FRONTEND KHÁCH HÀNG ====================
// Các URL dưới đây là trang khách hàng nhìn thấy trên website bán hàng.
Route::get('/', function () {
    $categories = App\Models\DanhMuc::withCount('products')->get();
    $allProducts = App\Models\SanPham::with(['category', 'images'])
        ->where('status', '!=', 'discontinued')
        ->oldest()
        ->get();
    $products = App\Models\SanPham::with(['category', 'images'])
        ->where('status', '!=', 'discontinued')
        ->oldest()
        ->paginate(8)
        ->withQueryString()//chuyẻn sản phẩm mới về sau
        ->fragment('home-products');

    return view('clients.pages.trang_chu', compact('categories', 'allProducts', 'products'));
})->name('home');

Route::post('/chatbot/message', [App\Http\Controllers\Clients\TroLyChatController::class, 'sendMessage'])->name('chatbot.message');

Route::get('/about', function () {
    return view('clients.pages.ve_chung_toi');
});
Route::get('/service', function () {
    return view('clients.pages.dich_vu');
});
Route::get('/team', function () {
    return view('clients.pages.doi_ngu');
});
Route::get('/faq', function () {
    return view('clients.pages.cau_hoi_thuong_gap');
});
Route::get('/contact', [App\Http\Controllers\Clients\KhachHangController::class, 'contact'])->name('contact');
Route::post('/contact', [App\Http\Controllers\Clients\KhachHangController::class, 'sendContact'])->name('contact.send');
Route::get('/products', [App\Http\Controllers\Clients\SanPhamController::class, 'index'])->name('products.index');
Route::get('/products/{product:slug}', [App\Http\Controllers\Clients\SanPhamController::class, 'show'])->name('products.show');
Route::get('/register', [App\Http\Controllers\Clients\XacThucController::class, 'ShowregisterForm'])->name('register');
Route::post('/register', [App\Http\Controllers\Clients\XacThucController::class, 'register'])-> name('post-register');

Route::get('/login', [App\Http\Controllers\Clients\XacThucController::class, 'ShowloginForm'])->name('login');
Route::post('/login', [App\Http\Controllers\Clients\XacThucController::class, 'login'])-> name('post-login');
Route::post('/logout', [App\Http\Controllers\Clients\XacThucController::class, 'logout'])->name('logout');
Route::get('/logout', [App\Http\Controllers\Clients\XacThucController::class, 'logout'])->name('logout.get');

Route::get('/forgot-password', [App\Http\Controllers\Clients\QuenMatKhauController::class, 'showForgotPasswordForm'])->name('password.request');
Route::post('/forgot-password', [App\Http\Controllers\Clients\QuenMatKhauController::class, 'sendResetLink'])->name('password.email');

Route::get('/reset-password/{token}', [App\Http\Controllers\Clients\DatLaiMatKhauController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [App\Http\Controllers\Clients\DatLaiMatKhauController::class, 'resetPassword'])->name('password.update');

Route::post('/cart', [App\Http\Controllers\Clients\GioHangController::class, 'store'])->name('cart.store');

// Backend xử lý tài khoản khách hàng, giỏ hàng, thanh toán và đơn hàng.
// Giao diện trả về tương ứng nằm trong resources/views/clients.
Route::middleware('auth')->group(function () {
    Route::get('/account', [App\Http\Controllers\Clients\KhachHangController::class, 'account'])->name('account');
    Route::put('/account', [App\Http\Controllers\Clients\KhachHangController::class, 'updateAccount'])->name('account.update');
    Route::get('/wishlist', [App\Http\Controllers\Clients\DanhSachYeuThichController::class, 'index'])->name('wishlist.index');
    Route::post('/wishlist/{product}', [App\Http\Controllers\Clients\DanhSachYeuThichController::class, 'store'])->name('wishlist.store');
    Route::delete('/wishlist/{product}', [App\Http\Controllers\Clients\DanhSachYeuThichController::class, 'destroy'])->name('wishlist.destroy');
    Route::get('/cart', [App\Http\Controllers\Clients\GioHangController::class, 'index'])->name('cart.index');
    Route::patch('/cart/{cartItem}', [App\Http\Controllers\Clients\GioHangController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{cartItem}', [App\Http\Controllers\Clients\GioHangController::class, 'destroy'])->name('cart.destroy');
    Route::get('/checkout', [App\Http\Controllers\Clients\ThanhToanController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [App\Http\Controllers\Clients\ThanhToanController::class, 'store'])->name('checkout.store');
    Route::get('/orders', [App\Http\Controllers\Clients\KhachHangController::class, 'orders'])->name('orders.index');
    Route::get('/orders/{order}', [App\Http\Controllers\Clients\ThanhToanController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/confirm-payment', [App\Http\Controllers\Clients\ThanhToanController::class, 'confirmPayment'])->name('orders.confirm-payment');
    Route::post('/orders/{order}/return-request', [App\Http\Controllers\Clients\ThanhToanController::class, 'requestReturn'])->name('orders.return-request');
    Route::post('/orders/{order}/confirm-received', [App\Http\Controllers\Clients\ThanhToanController::class, 'confirmReceived'])->name('orders.confirm-received');
    Route::post('/products/{product:slug}/reviews', [App\Http\Controllers\Clients\SanPhamController::class, 'storeReview'])->name('products.reviews.store');
});

Route::get('/employee-email/confirm/{employee}', [App\Http\Controllers\EmployeeEmailConfirmationController::class, 'show'])
    ->middleware('signed')
    ->name('employee.email.confirm.show');
Route::post('/employee-email/confirm/{employee}', [App\Http\Controllers\EmployeeEmailConfirmationController::class, 'confirm'])
    ->middleware('signed')
    ->name('employee.email.confirm.submit');

/*
|--------------------------------------------------------------------------
| FRONTEND QUẢN TRỊ + BACKEND QUẢN LÝ
|--------------------------------------------------------------------------
| Các URL /admin là màn hình quản trị viên/nhân viên.
| View: resources/views/admin
| Xử lý dữ liệu: app/Http/Controllers/Admin
| Bảo vệ quyền: app/Http/Middleware/KiemTraNhanVienMiddleware và KiemTraQuanTriMiddleware
*/

Route::get('/admin/login', function () {
    return redirect()->route('admin.login', ['admin_session' => bin2hex(random_bytes(16))]);
})->name('admin.open');

Route::prefix('admin/session/{admin_session}')->where(['admin_session' => '[a-f0-9]{32}|new'])->name('admin.')->group(function () {
    // FRONTEND: màn hình đăng nhập quản trị; BACKEND: Admin\XacThucController xử lý đăng nhập.
    Route::get('/login', [App\Http\Controllers\Admin\XacThucController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [App\Http\Controllers\Admin\XacThucController::class, 'login'])->name('login.submit');// sử lý email
    Route::post('/logout', [App\Http\Controllers\Admin\XacThucController::class, 'logout'])->name('logout');

    // BACKEND: KiemTraNhanVienMiddleware kiểm tra phiên đăng nhập và quyền admin/staff.
    Route::middleware('staff')->group(function () {
        // FRONTEND ADMIN: bảng điều khiển; BACKEND: TongQuanController.
        Route::get('/', [App\Http\Controllers\Admin\TongQuanController::class, 'index'])->name('dashboard');

        // FRONTEND ADMIN + BACKEND: quản lý sản phẩm.
        Route::resource('products', App\Http\Controllers\Admin\SanPhamController::class);
        Route::delete('products/images/{image}', [App\Http\Controllers\Admin\SanPhamController::class, 'destroyImage'])->name('products.images.destroy');

        // FRONTEND ADMIN + BACKEND: quản lý danh mục.
        Route::resource('categories', App\Http\Controllers\Admin\DanhMucController::class)->except(['show']);

        // FRONTEND ADMIN + BACKEND: quản lý đơn hàng.
        Route::get('/orders', [App\Http\Controllers\Admin\DonHangController::class, 'index'])->name('orders.index');
        Route::get('/orders/notifications', [App\Http\Controllers\Admin\DonHangController::class, 'shiftNotifications'])->name('orders.notifications');
        Route::get('/orders/{order}', [App\Http\Controllers\Admin\DonHangController::class, 'show'])->name('orders.show');
        Route::patch('/orders/{order}/status', [App\Http\Controllers\Admin\DonHangController::class, 'updateStatus'])->name('orders.status');
        Route::patch('/orders/{order}/payment', [App\Http\Controllers\Admin\DonHangController::class, 'updatePayment'])->name('orders.payment');
        Route::post('/orders/{order}/return/report', [App\Http\Controllers\Admin\DonHangController::class, 'reportReturnToAdmin'])->name('orders.return.report');
        Route::post('/orders/{order}/return/refund', [App\Http\Controllers\Admin\DonHangController::class, 'completeRefund'])->name('orders.return.refund');
        Route::patch('/orders/{order}/payment-proof/approve', [App\Http\Controllers\Admin\DonHangController::class, 'approvePaymentProof'])->name('orders.payment-proof.approve');
        Route::get('/orders/{order}/invoice', [App\Http\Controllers\Admin\DonHangController::class, 'invoice'])->name('orders.invoice');

        // FRONTEND ADMIN + BACKEND: quản lý ca làm việc và chấm công.
        Route::get('/shifts', [App\Http\Controllers\Admin\CaLamController::class, 'index'])->name('shifts.index');
        Route::post('/shifts/checkin', [App\Http\Controllers\Admin\CaLamController::class, 'checkIn'])->name('shifts.checkin');
        Route::get('/shifts/{workLog}/check-in-photo', [App\Http\Controllers\Admin\CaLamController::class, 'checkInPhoto'])->name('shifts.checkin-photo');
        Route::post('/shifts/checkout', [App\Http\Controllers\Admin\CaLamController::class, 'checkOut'])->name('shifts.checkout');
        Route::post('/shifts/change-requests', [App\Http\Controllers\Admin\CaLamController::class, 'submitChangeRequest'])->name('shifts.change-requests.store');
        Route::patch('/shifts/change-requests/{changeRequest}/approve', [App\Http\Controllers\Admin\CaLamController::class, 'approveChangeRequest'])->middleware('admin')->name('shifts.change-requests.approve');
        Route::patch('/shifts/change-requests/{changeRequest}/reject', [App\Http\Controllers\Admin\CaLamController::class, 'rejectChangeRequest'])->middleware('admin')->name('shifts.change-requests.reject');
        Route::get('/shifts/export', [App\Http\Controllers\Admin\CaLamController::class, 'export'])->name('shifts.export');
        Route::get('/shifts/payroll', [App\Http\Controllers\Admin\BangLuongController::class, 'index'])->name('shifts.payroll');
        Route::put('/shifts/payroll/rates', [App\Http\Controllers\Admin\BangLuongController::class, 'updateRates'])->middleware('admin')->name('shifts.payroll.rates');

        // FRONTEND ADMIN + BACKEND: báo cáo và thống kê kinh doanh.
        Route::get('/reports', [App\Http\Controllers\Admin\BaoCaoController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-sales', [App\Http\Controllers\Admin\BaoCaoController::class, 'exportSales'])->name('reports.export.sales');

        // FRONTEND ADMIN + BACKEND: quản lý đánh giá sản phẩm.
        Route::get('/reviews', [App\Http\Controllers\Admin\DanhGiaController::class, 'index'])->name('reviews.index');
        Route::delete('/reviews/{review}', [App\Http\Controllers\Admin\DanhGiaController::class, 'destroy'])->name('reviews.destroy');

        // FRONTEND ADMIN + BACKEND: quản lý liên hệ và tư vấn.
        Route::get('/contacts', [App\Http\Controllers\Admin\LienHeController::class, 'index'])->name('contacts.index');
        Route::patch('/contacts/{contact}/toggle', [App\Http\Controllers\Admin\LienHeController::class, 'toggleReplied'])->name('contacts.toggle');
        Route::delete('/contacts/{contact}', [App\Http\Controllers\Admin\LienHeController::class, 'destroy'])->name('contacts.destroy');

        // FRONTEND ADMIN + BACKEND: hồ sơ cá nhân và đổi mật khẩu.
        Route::get('/profile', [App\Http\Controllers\Admin\HoSoController::class, 'index'])->name('profile.index');
        Route::put('/profile', [App\Http\Controllers\Admin\HoSoController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [App\Http\Controllers\Admin\HoSoController::class, 'changePassword'])->name('profile.password');

        // BACKEND: KiemTraQuanTriMiddleware giới hạn các chức năng chỉ dành cho quản trị viên.
        Route::middleware('admin')->group(function () {
            Route::resource('users', App\Http\Controllers\Admin\NguoiDungController::class)->except(['show']);
            Route::patch('users/{user}/toggle', [App\Http\Controllers\Admin\NguoiDungController::class, 'toggleStatus'])->name('users.toggle');
        });
    });
});

// Existing bookmarks open a fresh, independent admin/staff session.
Route::get('/admin/{path?}', function (\Illuminate\Http\Request $request, $path = '') {
    return redirect('/admin/session/'.bin2hex(random_bytes(16)).($path ? '/'.$path : '')
        .($request->getQueryString() ? '?'.$request->getQueryString() : ''));
})->where('path', '(?!session/).*');
