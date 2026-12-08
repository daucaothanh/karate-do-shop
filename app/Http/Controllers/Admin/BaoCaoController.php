<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\DieuKhien;
use App\Models\DonHang;
use App\Models\SanPham;
use App\Models\NguoiDung;
use App\Models\DanhMuc;
use App\Models\CaLamViec;
use App\Support\ExcelReportExporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BaoCaoController extends DieuKhien
{
    /**
     * Báo cáo kinh doanh & Doanh thu tổng hợp
     */
    public function index(Request $request)
    {
        $fromDate = $request->input('from_date', now()->startOfMonth()->format('Y-m-d'));
        $toDate = $request->input('to_date', now()->format('Y-m-d'));
        $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'staff_id' => ['nullable', 'integer', 'exists:users,id'],
            'shift_id' => ['nullable', 'integer', 'exists:work_shifts,id'],
            'payment_type' => ['nullable', 'in:cash,banking'],
        ]);

        $currentUser = Auth::guard('admin')->user();
        $isAdmin = $currentUser && $currentUser->isAdmin();
        $assignedShiftId = $isAdmin ? null : $currentUser?->assignedShiftIdForDate();
        $reportOrders = $this->ordersForReport($request, $fromDate, $toDate);
        $reportOrders = new \Illuminate\Database\Eloquent\Collection($reportOrders->all());
        $reportOrders->load(['payment', 'shippingAddress', 'user', 'handledByStaff']);
        $reportOrderIds = $reportOrders->pluck('id')->all();
        $paymentType = $request->input('payment_type');
        $orderDetails = $paymentType
            ? $reportOrders->filter(function ($order) use ($paymentType) {
                $method = strtolower($order->payment?->payment_method ?? '');
                if ($paymentType === 'cash') {
                    return str_contains($method, 'cod') || str_contains($method, 'cash');
                }

                return str_contains($method, 'chuyển khoản')
                    || str_contains($method, 'banking')
                    || str_contains($method, 'paypal');
            })->values()
            : $reportOrders;

        // 1. Doanh thu theo ngày trong khoảng thời gian đã chọn
        $salesData = $reportOrders->groupBy(function ($order) {
            return ($order->confirmed_at ?: $order->created_at)->format('Y-m-d');
        })->sortKeys()->map(function ($orders, $date) {
            return (object) [
                'date' => $date,
                'total_orders' => $orders->count(),
                'revenue' => $orders->sum('total_price'),
            ];
        })->values();

        $dates = $salesData->pluck('date')->map(function ($d) {
            return \Carbon\Carbon::parse($d)->format('d/m');
        })->toArray();
        $revenues = $salesData->pluck('revenue')->toArray();
        $orderCounts = $salesData->pluck('total_orders')->toArray();

        // 2. Thống kê theo Ca làm việc trong khoảng thời gian
        $shiftReports = $reportOrders->whereNotNull('shift_name')->groupBy('shift_name')->map(function ($orders, $shiftName) {
            return (object) [
                'shift_id' => $orders->first()->shift_id,
                'shift_name' => $shiftName,
                'total_orders' => $orders->count(),
                'total_revenue' => $orders->sum('total_price'),
                'cash_revenue' => $this->paymentRevenue($orders, 'cash'),
                'banking_revenue' => $this->paymentRevenue($orders, 'banking'),
            ];
        })->values();

        // 3. Hiệu suất nhân viên xử lý đơn trong khoảng thời gian
        $staffPerformances = NguoiDung::whereHas('role', function ($q) {
                $q->whereIn('name', ['admin', 'staff']);
            })
            ->when(!$isAdmin, fn ($query) => $query->whereKey($currentUser?->id))
            ->withCount(['handledOrders as total_orders_handled' => function ($query) use ($reportOrderIds) {
                $query->whereIn('orders.id', $reportOrderIds);
            }])
            ->withSum(['handledOrders as total_revenue_handled' => function ($query) use ($reportOrderIds) {
                $query->whereIn('orders.id', $reportOrderIds);
            }], 'total_price')
            ->orderByDesc('total_orders_handled')
            ->get();

        // 4. Sản phẩm bán chạy nhất
        $topProducts = SanPham::with('category')
            ->withCount(['orderItems as total_sold' => function ($query) use ($reportOrderIds) {
                $query->whereIn('order_id', $reportOrderIds)
                    ->select(DB::raw('coalesce(sum(quantity), 0)'));
            }])
            ->orderByDesc('total_sold')
            ->take(10)
            ->get();

        // 5. Tổng hợp tóm tắt
        $totalRevenuePeriod = $reportOrders->sum('total_price');
        $totalOrdersPeriod = $reportOrders->count();
        $cashRevenuePeriod = $this->paymentRevenue($reportOrders, 'cash');
        $bankingRevenuePeriod = $this->paymentRevenue($reportOrders, 'banking');

        $staffMembers = NguoiDung::whereHas('role', function ($q) {
            $q->whereIn('name', ['admin', 'staff']);
        })->when(!$isAdmin, fn ($query) => $query->whereKey($currentUser?->id))
            ->orderBy('name')->get();
        $shifts = CaLamViec::when(!$isAdmin, function ($query) use ($assignedShiftId) {
            $query->whereKey($assignedShiftId);
        })->orderBy('start_time')->get();

        return view('admin.reports.bao_cao', compact(
            'fromDate',
            'toDate',
            'dates',
            'revenues',
            'orderCounts',
            'shiftReports',
            'staffPerformances',
            'topProducts',
            'totalRevenuePeriod',
            'totalOrdersPeriod',
            'cashRevenuePeriod',
            'bankingRevenuePeriod',
            'orderDetails',
            'paymentType',
            'staffMembers',
            'shifts',
            'isAdmin',
            'assignedShiftId'
        ));
    }

    private function ordersForReport(Request $request, string $fromDate, string $toDate)
    {
        $user = Auth::guard('admin')->user();
        $isAdmin = $user && $user->isAdmin();
        $staffId = $isAdmin ? $request->input('staff_id') : $user?->id;
        $shiftId = $isAdmin ? $request->input('shift_id') : $user?->assignedShiftIdForDate();
        if (!$isAdmin && !$shiftId) {
            return collect();
        }

        $orders = DonHang::query()
            ->with('payment')
            ->whereIn('status', ['completed', 'shipping', 'processing'])
            ->whereNull('refunded_at');

        if (!$staffId && !$shiftId) {
            return $orders
                ->whereDate('created_at', '>=', $fromDate)
                ->whereDate('created_at', '<=', $toDate)
                ->get();
        }

        $orders->whereNotNull('confirmed_at')
            ->whereBetween('confirmed_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59'])
            ->when($staffId, fn ($query) => $query->where('handled_by', $staffId))
            ->when($shiftId, fn ($query) => $query->where('shift_id', $shiftId));

        return $orders->get();
    }

    private function paymentRevenue($orders, string $type)
    {
        return $orders->filter(function ($order) use ($type) {
            $method = strtolower($order->payment?->payment_method ?? '');
            if ($type === 'cash') {
                return str_contains($method, 'cod') || str_contains($method, 'cash');
            }

            return str_contains($method, 'chuyển khoản')
                || str_contains($method, 'banking')
                || str_contains($method, 'paypal');
        })->sum(fn ($order) => $order->payment?->amount ?? $order->total_price);
    }

    /**
     * Xuất báo cáo doanh thu thành bảng Excel có định dạng.
     */
    public function exportSales(Request $request)
    {
        $fromDate = $request->input('from_date', now()->startOfMonth()->format('Y-m-d'));
        $toDate = $request->input('to_date', now()->format('Y-m-d'));
        $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'staff_id' => ['nullable', 'integer', 'exists:users,id'],
            'shift_id' => ['nullable', 'integer', 'exists:work_shifts,id'],
        ]);

        $fileName = "Bao_cao_doanh_thu_KarateDo_{$fromDate}_den_{$toDate}.xlsx";

        $orders = $this->ordersForReport($request, $fromDate, $toDate)
            ->load(['shippingAddress', 'user', 'handledByStaff']);
        $staffName = $request->filled('staff_id')
            ? (NguoiDung::find($request->input('staff_id'))->name ?? 'Nhân viên đã chọn')
            : 'Tất cả nhân viên';
        $shiftName = $request->filled('shift_id')
            ? (CaLamViec::find($request->input('shift_id'))->name ?? 'Ca đã chọn')
            : 'Tất cả ca';
        $rows = $orders->map(function ($order) {
            return [
                $order->id,
                $order->created_at->format('d/m/Y H:i'),
                $order->shippingAddress->fullname ?? ($order->user->name ?? 'N/A'),
                $order->shippingAddress->phone ?? ($order->user->phone_number ?? 'N/A'),
                $order->total_price,
                $order->status,
                $order->shift_name ?? 'Chưa gán',
                $order->handledByStaff->name ?? 'Tự động',
                $order->confirmed_at ? $order->confirmed_at->format('d/m/Y H:i') : '',
            ];
        });

        return app(ExcelReportExporter::class)->download(
            $fileName,
            'BÁO CÁO DOANH THU & ĐƠN HÀNG',
            "Kỳ báo cáo: {$fromDate} đến {$toDate} | {$staffName} | {$shiftName}",
            ['Mã Đơn', 'Ngày đặt', 'Khách hàng', 'Số điện thoại', 'Tổng tiền (VNĐ)', 'Trạng thái đơn', 'Ca làm việc', 'Nhân viên xử lý', 'Thời gian xác nhận'],
            $rows,
            [12, 21, 26, 18, 22, 20, 26, 30, 23],
            [0, 4]
        );
    }
}
