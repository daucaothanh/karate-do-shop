<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\DieuKhien;
use App\Models\DonHang;
use App\Models\SanPham;
use App\Models\NguoiDung;
use App\Models\DanhMuc;
use App\Models\DanhGia;
use App\Models\LienHe;
use App\Models\ChiTietDonHang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TongQuanController extends DieuKhien
{
    /**
     * Hiển thị bảng điều khiển tổng quan (Dashboard)
     */
    public function index()
    {
        $currentUser = auth('admin')->user();
        if (!$currentUser || !$currentUser->isAdmin()) {
            return redirect()->route('admin.orders.index')
                ->with('error', 'Bảng điều khiển chỉ dành cho quản trị viên.');
        }

        // 1. Thống kê tổng quan KPI
        $totalRevenue = DonHang::whereNull('refunded_at')
            ->whereIn('status', ['completed', 'shipping', 'processing'])
            ->sum('total_price');

        $totalOrders = DonHang::count();
        $pendingOrders = DonHang::where('status', 'pending')->count();
        $processingOrders = DonHang::where('status', 'processing')->count();
        $shippingOrders = DonHang::where('status', 'shipping')->count();
        $completedOrders = DonHang::where('status', 'completed')->whereNull('refunded_at')->count();
        $refundedOrders = DonHang::where(function ($query) {
            $query->where('status', 'refunded')
                ->orWhereNotNull('refunded_at');
        })->count();
        $cancelledOrders = DonHang::where('status', 'cancelled')->count();

        $totalProducts = SanPham::count();
        $lowStockProductsCount = SanPham::where('stock', '<=', 5)->count();

        $totalCustomers = NguoiDung::whereHas('role', function ($query) {
            $query->where('name', 'customer');
        })->count();

        $totalStaff = NguoiDung::whereHas('role', function ($query) {
            $query->where('name', 'staff');
        })->count();

        // 2. Dữ liệu biểu đồ doanh thu theo 6 tháng gần nhất
        $months = [];
        $monthlyRevenues = [];
        $monthlyOrderCounts = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthDate = now()->subMonths($i);
            $monthLabel = 'Tháng ' . $monthDate->format('m/Y');
            $months[] = $monthLabel;

            $monthStart = $monthDate->copy()->startOfMonth();
            $monthEnd = $monthDate->copy()->endOfMonth();

            $rev = DonHang::whereNull('refunded_at')
                ->whereIn('status', ['completed', 'shipping', 'processing'])
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->sum('total_price');

            $cnt = DonHang::whereBetween('created_at', [$monthStart, $monthEnd])->count();

            $monthlyRevenues[] = (float) $rev;
            $monthlyOrderCounts[] = $cnt;
        }

        // 3. Đơn hàng gần đây nhất
        $recentOrders = DonHang::with(['user', 'shippingAddress'])
            ->latest()
            ->take(7)
            ->get();

        // 4. Sản phẩm bán chạy nhất
        $topProducts = SanPham::with(['category', 'images'])
            ->withCount(['orderItems as total_sold' => function ($query) {
                $query->select(DB::raw('coalesce(sum(quantity), 0)'));
            }])
            ->orderByDesc('total_sold')
            ->take(5)
            ->get();

        // 5. Sản phẩm sắp hết hàng (tồn kho <= 5)
        $lowStockProducts = SanPham::with('category')
            ->where('stock', '<=', 5)
            ->orderBy('stock', 'asc')
            ->take(5)
            ->get();

        // 6. Đánh giá mới nhất
        $recentReviews = DanhGia::with(['user', 'product'])
            ->latest()
            ->take(5)
            ->get();

        // 7. Tin nhắn liên hệ mới nhất
        $recentContacts = LienHe::latest()
            ->take(5)
            ->get();

        return view('admin.dashboard.tong_quan', compact(
            'totalRevenue',
            'totalOrders',
            'pendingOrders',
            'processingOrders',
            'shippingOrders',
            'completedOrders',
            'refundedOrders',
            'cancelledOrders',
            'totalProducts',
            'lowStockProductsCount',
            'totalCustomers',
            'totalStaff',
            'months',
            'monthlyRevenues',
            'monthlyOrderCounts',
            'recentOrders',
            'topProducts',
            'lowStockProducts',
            'recentReviews',
            'recentContacts'
        ));
    }
}
