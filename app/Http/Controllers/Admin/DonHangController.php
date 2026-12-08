<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\DieuKhien;
use App\Models\DonHang;
use App\Models\LichSuTrangThaiDonHang;
use App\Models\ThanhToan;
use App\Models\NguoiDung;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DonHangController extends DieuKhien
{
    /**
     * Danh sách đơn hàng Karate-Do Shop
     */
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', 'in:pending,processing,shipping,completed,cancelled,refunded'],
            'return_requested' => ['nullable', 'in:1'],
            'confirmed' => ['nullable', 'in:1'],
            'approval_period' => ['nullable', 'in:day,week,month'],
            'shift_name' => ['nullable', 'string', 'max:255'],
            'handled_by' => ['nullable', 'integer', 'exists:users,id'],
            'keyword' => ['nullable', 'string', 'max:255'],
            'from_date' => ['nullable', 'date_format:Y-m-d'],
            'to_date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        /** @var NguoiDung|null $currentUser */
        $currentUser = Auth::guard('admin')->user();
        abort_unless($currentUser instanceof NguoiDung, 403);
        $isAdmin = $currentUser->isAdmin();
        $assignedShiftId = $isAdmin ? null : $currentUser->assignedShiftIdForDate();

        $scopedOrders = DonHang::query();
        if (!$isAdmin) {
            $assignedShift = $assignedShiftId ? \App\Models\CaLamViec::find($assignedShiftId) : null;
            $scopedOrders->where(function ($query) use ($assignedShiftId, $assignedShift) {
                if (!$assignedShiftId) {
                    $query->whereRaw('1 = 0');
                    return;
                }

                $query->where('shift_id', $assignedShiftId);
                if ($assignedShift) {
                    $query->orWhere(function ($legacyQuery) use ($assignedShift) {
                        $legacyQuery->whereNull('shift_id')
                            ->where('shift_name', $assignedShift->name);
                    });
                }
            });
        }

        $query = (clone $scopedOrders)->with(['user', 'shippingAddress', 'payment', 'handledByStaff']);

        // Lọc theo trạng thái đơn
        if ($request->filled('status')) {
            if ($request->status === 'refunded') {
                $query->where(function ($statusQuery) {
                    $statusQuery->where('status', 'refunded')
                        ->orWhereNotNull('refunded_at');
                });
            } elseif ($request->status === 'completed') {
                $query->where('status', 'completed')->whereNull('refunded_at');
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('return_requested')) {
            $query->whereNotNull('return_requested_at')
                ->whereNull('refunded_at')
                ->where('status', '!=', 'refunded');
        }

        if ($request->filled('confirmed')) {
            $query->whereNotNull('confirmed_at');
        }

        // Lọc theo ca làm việc
        if ($isAdmin && $request->filled('shift_name')) {
            $query->where('shift_name', $request->shift_name);
        }

        // Lọc theo nhân viên xử lý
        if ($isAdmin && $request->filled('handled_by')) {
            $query->where('handled_by', $request->handled_by);
        }

        // Tìm kiếm theo mã đơn hoặc thông tin khách hàng
        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('id', $keyword)
                  ->orWhereHas('user', function ($subQ) use ($keyword) {
                      $subQ->where('name', 'like', "%{$keyword}%")
                           ->orWhere('email', 'like', "%{$keyword}%")
                           ->orWhere('phone_number', 'like', "%{$keyword}%");
                  })
                  ->orWhereHas('shippingAddress', function ($subQ) use ($keyword) {
                      $subQ->where('fullname', 'like', "%{$keyword}%")
                           ->orWhere('phone', 'like', "%{$keyword}%")
                           ->orWhere('address', 'like', "%{$keyword}%");
                  });
            });
        }

        // Lọc theo ngày đặt
        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }
        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        $orders = $query->latest()->paginate(10);
        $orders->appends($request->query());

        // Đếm nhanh trạng thái
        $statusCounts = [
            'all' => (clone $scopedOrders)->count(),
            'pending' => (clone $scopedOrders)->where('status', 'pending')->count(),
            'processing' => (clone $scopedOrders)->where('status', 'processing')->count(),
            'shipping' => (clone $scopedOrders)->where('status', 'shipping')->count(),
            'completed' => (clone $scopedOrders)->where('status', 'completed')->whereNull('refunded_at')->count(),
            'cancelled' => (clone $scopedOrders)->where('status', 'cancelled')->count(),
            'refunded' => (clone $scopedOrders)->where(function ($query) {
                $query->where('status', 'refunded')
                    ->orWhereNotNull('refunded_at');
            })->count(),
            'return_requested' => (clone $scopedOrders)
                ->whereNotNull('return_requested_at')
                ->whereNull('refunded_at')
                ->where('status', '!=', 'refunded')
                ->count(),
        ];

        $approvalPeriod = $request->input('approval_period', 'day');
        $periodNow = Carbon::now();
        if ($approvalPeriod === 'week') {
            $periodStart = $periodNow->copy()->startOfWeek(Carbon::MONDAY);
            $periodEnd = $periodNow->copy()->endOfWeek(Carbon::SUNDAY);
            $approvalPeriodRange = $periodStart->format('d/m/Y') . ' - ' . $periodEnd->format('d/m/Y');
        } elseif ($approvalPeriod === 'month') {
            $periodStart = $periodNow->copy()->startOfMonth();
            $periodEnd = $periodNow->copy()->endOfMonth();
            $approvalPeriodRange = $periodStart->format('d/m/Y') . ' - ' . $periodEnd->format('d/m/Y');
        } else {
            $approvalPeriod = 'day';
            $periodStart = $periodNow->copy()->startOfDay();
            $periodEnd = $periodNow->copy()->endOfDay();
            $approvalPeriodRange = $periodStart->format('d/m/Y');
        }

        $approvedOrdersInPeriod = (clone $scopedOrders)
            ->whereNotNull('confirmed_at')
            ->whereNotNull('handled_by')
            ->whereBetween('confirmed_at', [$periodStart, $periodEnd]);
        $approvedCountsByStaff = (clone $approvedOrdersInPeriod)
            ->select('handled_by', DB::raw('COUNT(*) as approved_count'))
            ->groupBy('handled_by')
            ->pluck('approved_count', 'handled_by');
        $approvedCountInPeriod = (clone $approvedOrdersInPeriod)->count();
        $approvalStaff = NguoiDung::whereHas('role', function ($query) {
            $query->where('name', 'staff');
        })->when(!$isAdmin, function ($query) use ($currentUser) {
            $query->whereKey($currentUser->id);
        })->orderBy('name')->get();

        $shifts = \App\Models\CaLamViec::when(!$isAdmin, function ($query) use ($assignedShiftId) {
            $query->whereKey($assignedShiftId);
        })->orderBy('start_time')->get();
        $approvedCountsByShift = $shifts->mapWithKeys(function ($shift) use ($isAdmin) {
            $countQuery = DonHang::whereNotNull('confirmed_at');
            if (!$isAdmin) {
                $countQuery->where(function ($query) use ($shift) {
                    $query->where('shift_id', $shift->id)
                        ->orWhere(function ($legacyQuery) use ($shift) {
                            $legacyQuery->whereNull('shift_id')
                                ->where('shift_name', $shift->name);
                        });
                });
            } else {
                $countQuery->where(function ($query) use ($shift) {
                    $query->where('shift_id', $shift->id)
                        ->orWhere(function ($legacyQuery) use ($shift) {
                            $legacyQuery->whereNull('shift_id')
                                ->where('shift_name', $shift->name);
                        });
                });
            }

            return [$shift->id => $countQuery->count()];
        });

        // Danh sách nhân viên và ca trực để lọc
        $staffMembers = \App\Models\NguoiDung::whereHas('role', function ($q) {
            $q->whereIn('name', ['admin', 'staff']);
        })->when(!$isAdmin, function ($query) use ($currentUser) {
            $query->whereKey($currentUser->id);
        })->get();

        return view('admin.orders.danh_sach', compact(
            'orders',
            'statusCounts',
            'staffMembers',
            'shifts',
            'approvedCountsByShift',
            'approvalPeriod',
            'approvalPeriodRange',
            'approvalStaff',
            'approvedCountsByStaff',
            'approvedCountInPeriod',
            'isAdmin',
            'assignedShiftId'
        ));
    }

    /**
     * Chi tiết đơn hàng
     */
    public function show(DonHang $order)
    {
        $currentUser = Auth::guard('admin')->user();
        abort_unless($currentUser instanceof NguoiDung, 403);
        $assignedShiftId = $currentUser->isAdmin() ? null : $currentUser->assignedShiftIdForDate();
        $canApproveThisOrder = !$currentUser->isAdmin()
            && $currentUser->canApproveOrders()
            && $this->orderBelongsToStaffShift($order, $currentUser);

        $order->load([
            'user',
            'shippingAddress',
            'orderItems.product.images',
            'payment',
            'handledByStaff',
            'returnReportedBy',
            'orderStatusHistories' => function ($q) {
                $q->latest();
            }
        ]);

        return view('admin.orders.chi_tiet', compact('order', 'canApproveThisOrder'));
    }

    /**
     * Cập nhật trạng thái đơn hàng (kèm ghi nhận nhân viên và ca trực)
     */
    public function updateStatus(Request $request, DonHang $order)
    {
        /** @var NguoiDung|null $user */
        $user = Auth::guard('admin')->user();
        abort_unless($user instanceof NguoiDung, 403);
        abort_if($order->refunded_at || $order->status === 'refunded', 422, 'Đơn hàng đã hoàn tiền, không thể thay đổi trạng thái.');

        if ($user->isAdmin()) {
            return back()->with('error', 'Tài khoản Quản trị viên (Admin) không có quyền duyệt đơn. Chức năng duyệt đơn do Nhân viên trực ca đảm nhiệm.');
        }

        if ($user && !$user->canApproveOrders()) {
            $currentShiftName = \App\Models\CaLamViec::getCurrentShiftName();
            $userShiftName = $user->defaultShift ? $user->defaultShift->name : 'Chưa phân ca';
            return back()->with('error', "Bạn không thuộc ca trực hiện tại [{$currentShiftName}]. Tài khoản của bạn được phân công trực [{$userShiftName}]. Bạn chỉ có quyền xem, không được duyệt đơn.");
        }

        if (!$this->orderBelongsToStaffShift($order, $user)) {
            return back()->with('error', 'Đơn hàng này thuộc ca khác. Bạn chỉ được duyệt đơn của ca được phân công.');
        }

        $validated = $request->validate([
            'status' => ['required', 'in:pending,processing,shipping,completed,cancelled'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($order, $validated, $user) {
            $order = DonHang::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($this->orderBelongsToStaffShift($order, $user), 403, 'Đơn hàng này thuộc ca khác.');

            $oldStatus = $order->status;
            $newStatus = $validated['status'];

            if ($oldStatus !== $newStatus) {
                // Xác định ca làm việc hiện tại
                $currentShiftName = $order->shift_name ?: \App\Models\CaLamViec::getCurrentShiftName();

                if ($user) {
                    $activeLog = \App\Models\NhatKyLamViec::where('user_id', $user->id)
                        ->where('status', 'active')
                        ->latest()
                        ->first();

                    if ($activeLog) {
                        $currentShiftName = $activeLog->shift_name ?: $currentShiftName;
                        // Cộng dồn thống kê vào ca trực của nhân viên
                        if (
                            !$order->confirmed_at
                            && (int) $activeLog->shift_id === (int) $order->shift_id
                            && !in_array($newStatus, ['pending', 'cancelled'], true)
                        ) {
                            $activeLog->recordOrderHandled($order->total_price);
                        }
                    }
                }

                $order->status = $newStatus;
                if (!$order->confirmed_at && !in_array($newStatus, ['pending', 'cancelled'], true)) {
                    $order->confirmed_at = now();
                    $order->handled_by = $user->id;
                }
                $order->save();

                // Ghi nhận lịch sử thay đổi trạng thái
                $statusLabels = [
                    'pending' => 'Chờ xử lý',
                    'processing' => 'Đang xử lý / Đóng gói',
                    'shipping' => 'Đang giao hàng',
                    'completed' => 'Hoàn thành',
                    'cancelled' => 'Đã hủy đơn'
                ];

                $userName = $user ? $user->name : 'Hệ thống';
                $changeNote = "Chuyển từ [" . ($statusLabels[$oldStatus] ?? $oldStatus) . "] sang [" . ($statusLabels[$newStatus] ?? $newStatus) . "]. ";
                $changeNote .= "Ca trực: [{$currentShiftName}]. ";
                if (!empty($validated['note'])) {
                    $changeNote .= "Ghi chú: " . $validated['note'];
                }
                $changeNote .= " (Thực hiện bởi: {$userName})";

                LichSuTrangThaiDonHang::create([
                    'order_id' => $order->id,
                    'status' => $newStatus,
                    'note' => $changeNote,
                ]);

                // Gửi thông báo trực tiếp đến tài khoản khách hàng kèm lời cảm ơn
                if ($order->user_id) {
                    $customerMsg = match ($newStatus) {
                        'processing' => "Đơn hàng #{$order->id} của bạn đã được duyệt thành công! Karate-Do Shop chân thành cảm ơn bạn đã tin tưởng đặt mua võ phục và dụng cụ võ thuật.",
                        'shipping' => "Đơn hàng #{$order->id} đã được xuất kho và đang trên đường giao đến bạn. Karate-Do Shop chân thành cảm ơn Quý khách!",
                        'completed' => "Đơn hàng #{$order->id} đã giao thành công và hoàn tất! Karate-Do Shop trân trọng cảm ơn Quý khách đã đồng hành cùng chúng tôi.",
                        'cancelled' => "Đơn hàng #{$order->id} đã được cập nhật sang trạng thái Đã hủy đơn.",
                        default => "Đơn hàng #{$order->id} đã được cập nhật trạng thái: " . ($statusLabels[$newStatus] ?? $newStatus),
                    };

                    \App\Models\ThongBao::create([
                        'user_id' => $order->user_id,
                        'type' => 'order_status',
                        'message' => $customerMsg,
                        'link' => route('orders.show', $order->id),
                        'is_read' => 0,
                    ]);
                }
            }

        });

        return back()->with('success', 'Đã cập nhật trạng thái đơn hàng #' . $order->id . ' thành công theo ca trực.');
    }

    /**
     * Cập nhật trạng thái thanh toán
     */
    public function updatePayment(Request $request, DonHang $order)
    {
        /** @var NguoiDung|null $user */
        $user = Auth::guard('admin')->user();
        abort_if($order->refunded_at || $order->status === 'refunded', 422, 'Đơn hàng đã hoàn tiền, không thể cập nhật trạng thái thanh toán.');

        $validated = $request->validate([
            'payment_status' => ['required', 'in:pending,completed,failed'],
        ]);

        $payment = $order->payment;
        $oldPaymentStatus = $payment?->status;
        if ($payment) {
            $payment->update([
                'status' => $validated['payment_status'],
                'paid_at' => $validated['payment_status'] === 'completed'
                    ? ($payment->paid_at ?: now())
                    : null,
                'verification_message' => $validated['payment_status'] === 'completed'
                    ? null
                    : $payment->verification_message,
            ]);
        } else {
            ThanhToan::create([
                'order_id' => $order->id,
                'amount' => $order->total_price,
                'payment_method' => 'COD',
                'status' => $validated['payment_status'],
                'paid_at' => $validated['payment_status'] === 'completed' ? now() : null,
            ]);
        }

        if ($validated['payment_status'] === 'completed' && $oldPaymentStatus !== 'completed' && $order->user_id) {
            \App\Models\ThongBao::create([
                'user_id' => $order->user_id,
                'type' => 'payment_confirmed',
                'message' => "Thanh toán đơn hàng #{$order->id} đã được xác nhận đầy đủ.",
                'link' => route('orders.show', $order->id),
                'is_read' => 0,
            ]);
        }

        return back()->with('success', 'Đã cập nhật trạng thái thanh toán cho đơn hàng #' . $order->id);
    }

    public function reportReturnToAdmin(DonHang $order)
    {
        /** @var NguoiDung|null $user */
        $user = Auth::guard('admin')->user();
        abort_unless($user instanceof NguoiDung && $user->isStaff() && !$user->isAdmin(), 403);
        abort_unless($order->return_requested_at, 422, 'Đơn hàng chưa có yêu cầu hoàn hàng.');
        abort_if($order->refunded_at || $order->status === 'refunded', 422, 'Đơn hàng này đã được hoàn tiền.');

        $reported = DB::transaction(function () use ($order, $user) {
            $lockedOrder = DonHang::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedOrder->return_requested_at, 422, 'Đơn hàng chưa có yêu cầu hoàn hàng.');
            abort_if($lockedOrder->refunded_at || $lockedOrder->status === 'refunded', 422, 'Đơn hàng này đã được hoàn tiền.');

            if ($lockedOrder->return_reported_at) {
                return false;
            }

            $lockedOrder->update([
                'return_reported_at' => now(),
                'return_reported_by' => $user->id,
            ]);

            $adminIds = NguoiDung::whereHas('role', function ($query) {
                $query->where('name', 'admin');
            })->pluck('id');

            foreach ($adminIds as $adminId) {
                \App\Models\ThongBao::create([
                    'user_id' => $adminId,
                    'type' => 'return_request',
                    'message' => "Nhân viên {$user->name} đã kiểm tra và báo quản trị viên xử lý yêu cầu hoàn tiền đơn #{$lockedOrder->id}.",
                    'link' => url('/admin/orders/' . $lockedOrder->id),
                    'is_read' => 0,
                ]);
            }

            LichSuTrangThaiDonHang::create([
                'order_id' => $lockedOrder->id,
                'status' => $lockedOrder->status,
                'note' => "Nhân viên {$user->name} đã báo quản trị viên xử lý yêu cầu hoàn tiền.",
            ]);

            return true;
        });

        return back()->with(
            $reported ? 'success' : 'info',
            $reported
                ? 'Đã báo quản trị viên xử lý yêu cầu hoàn tiền.'
                : 'Yêu cầu hoàn tiền đã được báo quản trị viên trước đó.'
        );
    }

    public function completeRefund(Request $request, DonHang $order)
    {
        /** @var NguoiDung|null $user */
        $user = Auth::guard('admin')->user();
        abort_unless($user instanceof NguoiDung && $user->isAdmin(), 403);

        $request->validate([
            'refund_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'return_received' => ['accepted'],
        ], [
            'refund_proof.required' => 'Vui lòng tải ảnh biên lai chuyển khoản hoàn tiền.',
            'refund_proof.image' => 'Ảnh biên lai hoàn tiền không hợp lệ.',
            'refund_proof.mimes' => 'Biên lai phải có định dạng JPG, PNG hoặc WEBP.',
            'refund_proof.max' => 'Ảnh biên lai không được vượt quá 5 MB.',
            'return_received.accepted' => 'Vui lòng xác nhận đã nhận và kiểm tra hàng khách hoàn.',
        ]);

        DB::transaction(function () use ($order, $request, $user) {
            $lockedOrder = DonHang::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedOrder->return_requested_at, 422, 'Đơn hàng chưa có yêu cầu hoàn hàng.');
            abort_if($lockedOrder->refunded_at || $lockedOrder->status === 'refunded', 422, 'Đơn hàng này đã được hoàn tiền.');

            $refundAmount = $lockedOrder->total_price;
            $refundProofPath = $request->file('refund_proof')->store('refund-proofs', 'public');
            $lockedOrder->update([
                'refund_proof_image' => $refundProofPath,
                'refund_amount' => $refundAmount,
                'refunded_at' => now(),
                'status' => 'refunded',
            ]);

            LichSuTrangThaiDonHang::create([
                'order_id' => $lockedOrder->id,
                'status' => 'completed',
                'note' => 'Quản trị viên ' . $user->name . ' đã hoàn ' .
                    number_format((float) $refundAmount, 0, ',', '.') . ' ₫ cho đơn #' . $lockedOrder->id . '.',
            ]);

            if ($lockedOrder->user_id) {
                \App\Models\ThongBao::create([
                    'user_id' => $lockedOrder->user_id,
                    'type' => 'refund_completed',
                    'message' => 'Shop đã chuyển hoàn ' .
                        number_format((float) $refundAmount, 0, ',', '.') .
                        ' ₫ cho đơn #' . $lockedOrder->id .
                        '. Nội dung chuyển khoản: HOAN TIEN DH' . $lockedOrder->id .
                        '. Biên lai đã được đính kèm trong chi tiết đơn hàng.',
                    'link' => route('orders.show', $lockedOrder->id),
                    'is_read' => 0,
                ]);
            }
        });

        return back()->with('success', 'Đã ghi nhận chuyển khoản hoàn tiền và gửi biên lai cho khách hàng.');
    }

    /**
     * Xác nhận ảnh thanh toán và báo cho khách hàng.
     * Việc duyệt đơn vẫn thực hiện qua luồng cập nhật trạng thái cũ.
     */
    public function approvePaymentProof(Request $request, DonHang $order)
    {
        /** @var NguoiDung|null $user */
        $user = Auth::guard('admin')->user();
        abort_unless($user instanceof NguoiDung, 403);

        $validated = $request->validate([
            'transfer_at' => ['required', 'date_format:Y-m-d\TH:i'],
        ], [
            'transfer_at.required' => 'Vui lòng nhập ngày giờ hiển thị trên biên lai chuyển khoản.',
            'transfer_at.date_format' => 'Ngày giờ chuyển khoản không hợp lệ.',
        ]);

        $wasPaid = DB::transaction(function () use ($order, $user, $validated) {
            $order = DonHang::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $payment = ThanhToan::where('order_id', $order->id)->lockForUpdate()->firstOrFail();

            abort_unless($payment->payment_proof, 422, 'Đơn hàng chưa có ảnh xác nhận thanh toán.');
            abort_if($order->status === 'cancelled', 422, 'Không thể xác nhận thanh toán cho đơn hàng đã hủy.');

            $wasPaid = $payment->status === 'completed';
            $payment->update([
                'status' => 'completed',
                'paid_at' => $payment->paid_at ?: now(),
                'transfer_at' => Carbon::createFromFormat('Y-m-d\TH:i', $validated['transfer_at'])->toDateTimeString(),
                'verification_message' => null,
            ]);

            if (!$wasPaid) {
                LichSuTrangThaiDonHang::create([
                    'order_id' => $order->id,
                    'status' => $order->status,
                    'note' => "Đã kiểm tra ảnh và xác nhận thanh toán đầy đủ. Đơn hàng vẫn chờ nhân viên duyệt để chuẩn bị hàng. (Thực hiện bởi: {$user->name})",
                ]);

                if ($order->user_id) {
                    $customerMessage = "Ảnh thanh toán đơn hàng #{$order->id} đã được xác nhận. Đơn hàng đã thanh toán đầy đủ và đang chờ nhân viên duyệt để chuẩn bị hàng.";

                \App\Models\ThongBao::create([
                    'user_id' => $order->user_id,
                    'type' => 'payment_confirmed',
                    'message' => $customerMessage,
                    'link' => route('orders.show', $order->id),
                    'is_read' => 0,
                ]);
                }
            }

            return $wasPaid;
        });

        return back()->with('success', $wasPaid
            ? 'Đã cập nhật ngày giờ trên bill chuyển khoản cho đơn hàng #' . $order->id . '.'
            : 'Đã xác nhận thanh toán đầy đủ cho đơn hàng #' . $order->id . '. Đơn vẫn chờ nhân viên duyệt.');
    }

    /**
     * In hóa đơn / Phiếu xuất kho
     */
    public function invoice(DonHang $order)
    {
        $order->load(['user', 'shippingAddress', 'orderItems.product', 'payment']);
        return view('admin.orders.hoa_don', compact('order'));
    }

    /**
     * API Lấy thông báo đơn hàng chờ duyệt theo ca trực của nhân viên
     */
    public function shiftNotifications()
    {
        /** @var NguoiDung|null $user */
        $user = Auth::guard('admin')->user();
        if (!$user) {
            return response()->json([
                'count' => 0,
                'shift_name' => '',
                'can_approve' => false,
                'orders' => [],
                'actions' => [],
            ]);
        }

        $assignedShiftId = $user->isAdmin() ? null : $user->assignedShiftIdForDate();
        $myShift = $assignedShiftId
            ? \App\Models\CaLamViec::find($assignedShiftId)
            : $user->defaultShift;
        $query = DonHang::with(['shippingAddress', 'user'])->where('status', 'pending');

        if ($user->isStaff() && !$user->isAdmin()) {
            if ($assignedShiftId) {
                $query->where(function ($q) use ($assignedShiftId, $myShift) {
                    $q->where('shift_id', $assignedShiftId);
                    if ($myShift) {
                        $q->orWhere(function ($legacyQuery) use ($myShift) {
                            $legacyQuery->whereNull('shift_id')->where('shift_name', $myShift->name);
                        });
                    }
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $count = $query->count();
        $orders = $query->latest()->take(6)->get()->map(function ($order) {
            $customerName = $order->shippingAddress->fullname ?? ($order->user->name ?? 'Khách vãng lai');
            $customerPhone = $order->shippingAddress->phone ?? ($order->user->phone_number ?? '');
            return [
                'id' => $order->id,
                'customer' => $customerName,
                'phone' => $customerPhone,
                'total' => number_format($order->total_price, 0, ',', '.') . ' ₫',
                'time' => $order->created_at->diffForHumans(),
                'shift_name' => $order->shift_name ?: 'Chưa gán ca',
                'url' => route('admin.orders.show', $order->id),
            ];
        });
        $actions = \App\Models\ThongBao::where('user_id', $user->id)
            ->where('is_read', 0)
            ->whereIn('type', ['return_request', 'order_received'])
            ->orderByDesc('id')
            ->take(5)
            ->get()
            ->map(function ($notification) {
                return [
                    'id' => $notification->id,
                    'message' => $notification->message,
                    'url' => $notification->link,
                ];
            });

        $shiftName = $myShift ? $myShift->name : ($user->isAdmin() ? 'Tất cả các ca' : 'Chưa phân ca');

        return response()->json([
            'count' => $count,
            'shift_name' => $shiftName,
            'can_approve' => $user->canApproveOrders(),
            'orders' => $orders,
            'actions' => $actions,
        ]);
    }

    private function orderBelongsToStaffShift(DonHang $order, NguoiDung $user): bool
    {
        $assignedShiftId = $user->assignedShiftIdForDate();
        if (!$assignedShiftId) {
            return false;
        }

        if ((int) $order->shift_id === (int) $assignedShiftId) {
            return true;
        }

        $assignedShift = \App\Models\CaLamViec::find($assignedShiftId);

        return $order->shift_id === null
            && $assignedShift
            && $order->shift_name === $assignedShift->name;
    }
}
