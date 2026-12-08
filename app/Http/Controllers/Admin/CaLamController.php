<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\DieuKhien;
use App\Models\DonHang;
use App\Models\YeuCauDoiCa;
use App\Models\NhatKyLamViec;
use App\Models\NguoiDung;
use App\Models\CaLamViec;
use App\Models\ThongBao;
use App\Services\WorkLogAttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use RuntimeException;
use ZipArchive;

class CaLamController extends DieuKhien
{
    /**
     * Danh sách ca làm việc & Nhật ký chấm công nhân viên
     */
    public function index(Request $request)
    {
        /** @var NguoiDung|null $user */
        $user = Auth::guard('admin')->user();

        $attendanceService = app(WorkLogAttendanceService::class);
        if ($user) {
            $attendanceService->closeExpiredShifts($user->id);
        }

        $autoCheckoutNotifications = $user
            ? ThongBao::where('user_id', $user->id)
                ->where('type', 'shift_auto_checkout')
                ->where('is_read', 0)
                ->latest()
                ->get()
            : collect();

        if ($autoCheckoutNotifications->isNotEmpty()) {
            session()->flash('success', $autoCheckoutNotifications->pluck('message')->implode(' '));
            ThongBao::whereKey($autoCheckoutNotifications->modelKeys())->update(['is_read' => 1]);
        }

        // 1. Lấy ca làm việc đang trực của nhân viên hiện tại
        $currentWorkLog = null;
        if ($user) {
            $currentWorkLog = NhatKyLamViec::where('user_id', $user->id)
                ->with('shift')
                ->where('status', 'active')
                ->latest()
                ->first();
        }
        $currentLateMinutes = $currentWorkLog && $currentWorkLog->shift && $currentWorkLog->check_in_at
            ? $attendanceService->lateMinutes($currentWorkLog->shift, $currentWorkLog->check_in_at)
            : 0;

        // 2. Danh sách ca làm việc định nghĩa sẵn kèm nhân viên phân công
        $shifts = CaLamViec::with('assignedStaff')->get();
        $currentShift = CaLamViec::getCurrentShift();
        $todayAssignedShift = $user ? CaLamViec::find($user->assignedShiftIdForDate()) : null;

        // 3. Nhật ký làm việc (Work logs)
        $query = NhatKyLamViec::with(['user', 'shift'])->latest('login_at');

        // Lọc theo nhân viên
        if ($request->filled('staff_id')) {
            $query->where('user_id', $request->staff_id);
        }

        // Lọc theo ca làm việc
        if ($request->filled('shift_id')) {
            $query->where('shift_id', $request->shift_id);
        }

        // Lọc theo ngày
        if ($request->filled('date')) {
            $query->whereDate('login_at', $request->date);
        }

        $workLogs = $query->paginate(15);
        $workLogs->appends($request->query());

        // Tổng hợp tiền theo đúng khoảng thời gian trực của từng nhân viên.
        $logIds = collect($workLogs->items());
        $paymentStats = collect();
        if ($logIds->isNotEmpty()) {
            $rangeStart = $logIds->map(fn ($log) => $log->check_in_at ?: $log->login_at)->filter()->min();
            $rangeEnd = $logIds->map(fn ($log) => $log->check_out_at ?: now())->filter()->max();
            $staffIds = $logIds->pluck('user_id')->filter()->unique();
            $shiftIds = $logIds->pluck('shift_id')->filter()->unique();

            $orders = DonHang::with('payment')
                ->whereIn('handled_by', $staffIds)
                ->whereIn('shift_id', $shiftIds)
                ->whereNotNull('confirmed_at')
                ->where('status', '!=', 'cancelled')
                ->whereBetween('confirmed_at', [$rangeStart, $rangeEnd])
                ->get();

            foreach ($logIds as $log) {
                $start = $log->check_in_at ?: $log->login_at;
                $end = $log->check_out_at ?: now();
                $logOrders = $orders->filter(function ($order) use ($log, $start, $end) {
                    return (int) $order->handled_by === (int) $log->user_id
                        && (int) $order->shift_id === (int) $log->shift_id
                        && !$order->confirmed_at->lt($start)
                        && !$order->confirmed_at->gt($end);
                });

                $paymentStats->put($log->id, [
                    'cash' => $logOrders->filter(function ($order) {
                        $method = strtolower($order->payment?->payment_method ?? '');
                        return str_contains($method, 'cod') || str_contains($method, 'cash');
                    })
                        ->sum(fn ($order) => $order->payment?->amount ?? $order->total_price),
                    'banking' => $logOrders->filter(function ($order) {
                        $method = strtolower($order->payment?->payment_method ?? '');
                        return str_contains($method, 'chuyển khoản')
                            || str_contains($method, 'banking')
                            || str_contains($method, 'paypal');
                    })
                        ->sum(fn ($order) => $order->payment?->amount ?? $order->total_price),
                ]);
            }
        }

        // 4. Danh sách nhân viên (để filter)
        $staffMembers = NguoiDung::whereHas('role', function ($q) {
            $q->whereIn('name', ['admin', 'staff']);
        })->get();

        $changeRequests = YeuCauDoiCa::with(['user', 'currentShift', 'requestedShift', 'reviewer'])
            ->when($user && !$user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->latest('work_date')
            ->latest()
            ->get();

        // 5. Thống kê năng suất xử lý đơn theo ca hôm nay
        $todayShiftsStats = DonHang::select(
                'shift_name',
                DB::raw('count(*) as total_orders'),
                DB::raw('sum(total_price) as total_revenue')
            )
            ->whereDate('created_at', today())
            ->groupBy('shift_name')
            ->get();

        return view('admin.shifts.danh_sach', compact(
            'currentWorkLog',
            'currentLateMinutes',
            'shifts',
            'currentShift',
            'todayAssignedShift',
            'workLogs',
            'staffMembers',
            'todayShiftsStats',
            'paymentStats',
            'changeRequests'
        ));
    }

    /**
     * Nhân viên gửi yêu cầu đổi ca cho một ngày trong tương lai.
     */
    public function submitChangeRequest(Request $request)
    {
        /** @var NguoiDung|null $user */
        $user = Auth::guard('admin')->user();
        abort_unless($user && $user->isStaff() && !$user->isAdmin(), 403);

        $validated = $request->validate([
            'work_date' => ['required', 'date', 'after:today'],
            'requested_shift_id' => ['required', 'integer', 'exists:work_shifts,id'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $currentShiftId = $user->assignedShiftIdForDate($validated['work_date']);
        if ((int) $currentShiftId === (int) $validated['requested_shift_id']) {
            return back()->with('error', 'Ca đề nghị phải khác ca đang được phân công trong ngày đó.');
        }

        $alreadyPending = YeuCauDoiCa::where('user_id', $user->id)
            ->whereDate('work_date', $validated['work_date'])
            ->where('status', 'pending')
            ->exists();
        if ($alreadyPending) {
            return back()->with('error', 'Bạn đã có một yêu cầu đổi ca đang chờ duyệt cho ngày này.');
        }

        $changeRequest = YeuCauDoiCa::create([
            'user_id' => $user->id,
            'work_date' => $validated['work_date'],
            'current_shift_id' => $currentShiftId,
            'requested_shift_id' => $validated['requested_shift_id'],
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        $requestedShift = CaLamViec::find($validated['requested_shift_id']);
        $admins = NguoiDung::whereHas('role', fn ($query) => $query->where('name', 'admin'))->get();
        foreach ($admins as $admin) {
            \App\Models\ThongBao::create([
                'user_id' => $admin->id,
                'type' => 'shift_change_request',
                'message' => "{$user->name} xin đổi sang {$requestedShift->name} ngày " . Carbon::parse($validated['work_date'])->format('d/m/Y') . '.',
                'link' => route('admin.shifts.index'),
                'is_read' => 0,
            ]);
        }

        return back()->with('success', 'Đã gửi yêu cầu đổi ca đến quản trị viên.');
    }

    /**
     * Admin duyệt yêu cầu đổi ca theo ngày.
     */
    public function approveChangeRequest(YeuCauDoiCa $changeRequest)
    {
        /** @var NguoiDung|null $admin */
        $admin = Auth::guard('admin')->user();
        abort_unless($admin && $admin->isAdmin(), 403);

        if ($changeRequest->status !== 'pending') {
            return back()->with('error', 'Yêu cầu này đã được xử lý trước đó.');
        }

        $changeRequest->update([
            'status' => 'approved',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        \App\Models\ThongBao::create([
            'user_id' => $changeRequest->user_id,
            'type' => 'shift_change_approved',
            'message' => 'Yêu cầu đổi ca ngày ' . $changeRequest->work_date->format('d/m/Y') . ' đã được duyệt.',
            'link' => route('admin.shifts.index'),
            'is_read' => 0,
        ]);

        return back()->with('success', 'Đã duyệt yêu cầu đổi ca cho ' . ($changeRequest->user->name ?? 'nhân viên') . '.');
    }

    /**
     * Admin từ chối yêu cầu đổi ca.
     */
    public function rejectChangeRequest(Request $request, YeuCauDoiCa $changeRequest)
    {
        /** @var NguoiDung|null $admin */
        $admin = Auth::guard('admin')->user();
        abort_unless($admin && $admin->isAdmin(), 403);

        $validated = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($changeRequest->status !== 'pending') {
            return back()->with('error', 'Yêu cầu này đã được xử lý trước đó.');
        }

        $changeRequest->update([
            'status' => 'rejected',
            'reviewed_by' => $admin->id,
            'admin_note' => $validated['admin_note'] ?? null,
            'reviewed_at' => now(),
        ]);

        \App\Models\ThongBao::create([
            'user_id' => $changeRequest->user_id,
            'type' => 'shift_change_rejected',
            'message' => 'Yêu cầu đổi ca ngày ' . $changeRequest->work_date->format('d/m/Y') . ' đã bị từ chối.',
            'link' => route('admin.shifts.index'),
            'is_read' => 0,
        ]);

        return back()->with('success', 'Đã từ chối yêu cầu đổi ca.');
    }

    /**
     * Bắt đầu ca làm việc (Check-in)
     */
    public function checkIn(Request $request)
    {
        /** @var NguoiDung|null $user */
        $user = Auth::guard('admin')->user();
        if (!$user) {
            return redirect()->route('admin.login');
        }

        // Admin không chấm công
        if ($user->isAdmin()) {
            return back()->with('error', 'Tài khoản Quản trị viên (Admin) không thực hiện chấm công ca. Chức năng chấm công dành riêng cho Nhân viên trực ca.');
        }

        $attendanceService = app(WorkLogAttendanceService::class);
        $attendanceService->closeExpiredShifts($user->id);

        // Bắt buộc phải có ca phân công, kể cả ca được duyệt đổi riêng cho hôm nay
        $assignedShiftId = $user->assignedShiftIdForDate();
        if (!$assignedShiftId) {
            return back()->with('error', 'Tài khoản của bạn chưa được phân công ca làm việc. Vui lòng liên hệ Quản trị viên.');
        }

        // Kiểm tra xem thời điểm hiện tại có đúng ca làm việc phân công không
        if (!$user->canOperateInCurrentShift()) {
            $currentShiftName = CaLamViec::getCurrentShiftName();
            $myShiftName = CaLamViec::find($assignedShiftId)?->name ?: 'Chưa phân ca';
            return back()->with('error', "Hiện tại hệ thống đang trong [{$currentShiftName}]. Bạn được phân công làm việc ở [{$myShiftName}]. Bạn chỉ có quyền xem, không được phép chấm công ngoài ca trực của mình.");
        }

        // Kiểm tra ca gửi lên: Bắt buộc phải là ca được phân công
        $shiftId = (int) $request->input('shift_id', $assignedShiftId);
        if ($shiftId !== (int) $assignedShiftId) {
            $myShiftName = CaLamViec::find($assignedShiftId)?->name ?: 'được phân công';
            return back()->with('error', "Bạn chỉ được phép chấm công đúng ca làm việc của mình [{$myShiftName}].");
        }

        // Kiểm tra xem đã có ca nào đang mở không
        $existingLog = NhatKyLamViec::where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if ($existingLog) {
            return back()->with('error', 'Bạn đang trong ca trực [' . $existingLog->shift_name . ']. Hãy kết thúc ca trước khi bắt đầu ca mới.');
        }

        $validated = $request->validate([
            'face_photo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
            'face_photo_consent' => ['accepted'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'face_photo.required' => 'Vui lòng chụp ảnh xác nhận khuôn mặt trước khi check-in.',
            'face_photo.image' => 'Ảnh check-in không hợp lệ.',
            'face_photo.mimes' => 'Ảnh check-in phải ở định dạng JPG, PNG hoặc WebP.',
            'face_photo.max' => 'Ảnh check-in không được vượt quá 5 MB.',
            'face_photo_consent.accepted' => 'Bạn cần đồng ý lưu ảnh để hoàn tất check-in.',
        ]);

        $shift = CaLamViec::find($assignedShiftId);
        $shiftName = $shift ? $shift->name : CaLamViec::getCurrentShiftName();

        $checkInAt = now();
        $photoPath = $request->file('face_photo')->store('attendance/check-ins', 'public');
        if (!$photoPath) {
            return back()->with('error', 'Không thể lưu ảnh check-in. Vui lòng thử lại.');
        }

        NhatKyLamViec::create([
            'user_id' => $user->id,
            'shift_id' => $shift ? $shift->id : null,
            'shift_name' => $shiftName,
            'login_at' => $checkInAt,
            'check_in_at' => $checkInAt,
            'ip_address' => $request->ip(),
            'note' => $validated['note'] ?? 'Bắt đầu ca trực xử lý đơn hàng Karate-Do',
            'check_in_photo_path' => $photoPath,
            'face_photo_consent_at' => $checkInAt,
            'status' => 'active',
        ]);

        $lateMinutes = $shift
            ? $attendanceService->lateMinutes($shift, $checkInAt)
            : 0;

        if ($lateMinutes > 0) {
            $lateDuration = $attendanceService->formatDuration($lateMinutes);
            ThongBao::create([
                'user_id' => $user->id,
                'type' => 'late_check_in',
                'message' => "Bạn check-in ca [{$shiftName}] muộn {$lateDuration}.",
                'link' => route('admin.shifts.index'),
                'is_read' => 0,
            ]);

            return back()->with('success', "Đã Check-in ca {$shiftName}. Bạn đi muộn {$lateDuration} so với giờ bắt đầu ca.");
        }

        return back()->with('success', "Đã Check-in thành công vào {$shiftName}! Bắt đầu phiên làm việc.");
    }

    public function checkInPhoto(NhatKyLamViec $workLog)
    {
        /** @var NguoiDung|null $user */
        $user = Auth::guard('admin')->user();
        abort_unless($user && ($user->isAdmin() || (int) $workLog->user_id === (int) $user->id), 403);
        abort_unless($workLog->check_in_photo_path, 404);

        $disk = Storage::disk('public')->exists($workLog->check_in_photo_path) ? 'public' : 'local';
        abort_unless(Storage::disk($disk)->exists($workLog->check_in_photo_path), 404);

        return Storage::disk($disk)->response($workLog->check_in_photo_path, null, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Kết thúc ca làm việc (Check-out & Bàn giao ca)
     */
    public function checkOut(Request $request)
    {
        $user = Auth::guard('admin')->user();
        $autoClosedCount = app(WorkLogAttendanceService::class)->closeExpiredShifts($user->id);

        if ($autoClosedCount > 0) {
            ThongBao::where('user_id', $user->id)
                ->where('type', 'shift_auto_checkout')
                ->where('is_read', 0)
                ->update(['is_read' => 1]);

            return back()->with('success', 'Ca trực đã được hệ thống tự động kết thúc sau khi đủ 4 giờ làm việc.');
        }

        $workLog = NhatKyLamViec::where('user_id', $user->id)
            ->where('status', 'active')
            ->latest()
            ->first();

        if (!$workLog) {
            return back()->with('error', 'Không tìm thấy ca trực nào đang hoạt động.');
        }

        $checkOutTime = now();
        $checkInTime = $workLog->check_in_at ?: $workLog->login_at;
        $totalMinutes = $checkInTime->diffInMinutes($checkOutTime);

        $handoverNote = $request->input('note', '');
        $finalNote = $workLog->note;
        if (!empty($handoverNote)) {
            $finalNote .= " | Bàn giao ca: " . $handoverNote;
        }

        $workLog->update([
            'check_out_at' => $checkOutTime,
            'total_minutes' => $totalMinutes,
            'note' => $finalNote,
            'status' => 'completed',
        ]);

        $hours = floor($totalMinutes / 60);
        $mins = $totalMinutes % 60;
        $timeStr = $hours > 0 ? "{$hours} giờ {$mins} phút" : "{$mins} phút";

        return back()->with('success', "Đã kết thúc ca làm việc [{$workLog->shift_name}]. Tổng thời gian trực: {$timeStr}, Đã xử lý: {$workLog->orders_handled_count} đơn hàng.");
    }

    /**
     * Xuất báo cáo ca làm việc & chấm công thành bảng Excel có định dạng.
     */
    public function export(Request $request)
    {
        $fileName = 'Bao_cao_ca_lam_viec_KarateDo_' . date('Y_m_d_His') . '.xlsx';

        $query = NhatKyLamViec::with(['user', 'shift'])->latest('login_at');

        if ($request->filled('staff_id')) {
            $query->where('user_id', $request->staff_id);
        }
        if ($request->filled('date')) {
            $query->whereDate('login_at', $request->date);
        }

        $logs = $query->get();
        $columns = ['Mã Log', 'Nhân viên', 'Email', 'Tên Ca Trực', 'Giờ Check-in', 'Giờ Check-out', 'Thời lượng (Phút)', 'Số đơn đã xử lý', 'Doanh số xử lý (VNĐ)', 'Trạng thái', 'Ghi chú'];
        $lastColumn = 'K';
        $lastRow = count($logs) + 4;
        $xml = static function ($value): string {
            $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', (string) $value);

            return htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8');
        };
        $columnLetter = static function (int $column): string {
            $letter = '';
            while ($column > 0) {
                $remainder = ($column - 1) % 26;
                $letter = chr(65 + $remainder) . $letter;
                $column = intdiv($column - 1, 26);
            }

            return $letter;
        };
        $cell = static function (int $column, int $row, $value, int $style = 4, bool $numeric = false) use ($xml, $columnLetter): string {
            $reference = $columnLetter($column) . $row;

            if ($numeric && is_numeric($value)) {
                return '<c r="' . $reference . '" s="' . $style . '"><v>' . $value . '</v></c>';
            }

            return '<c r="' . $reference . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . $xml($value) . '</t></is></c>';
        };

        $rows = '';
        foreach ($columns as $index => $heading) {
            $rows .= $cell($index + 1, 4, $heading, 3);
        }
        $worksheetRows = '<row r="1" ht="34" customHeight="1"><c r="A1" s="1" t="inlineStr"><is><t>' . $xml('BÁO CÁO CA LÀM VIỆC & CHẤM CÔNG') . '</t></is></c></row>'
            . '<row r="2" ht="23" customHeight="1"><c r="A2" s="2" t="inlineStr"><is><t>' . $xml('Bộ lọc: ' . ($request->filled('staff_id') ? 'Nhân viên #' . $request->input('staff_id') : 'Tất cả nhân viên') . ' | ' . ($request->filled('date') ? 'Ngày ' . $request->input('date') : 'Tất cả ngày')) . '</t></is></c></row>'
            . '<row r="3" ht="21" customHeight="1"><c r="A3" s="2" t="inlineStr"><is><t>' . $xml('Thời gian xuất: ' . now()->format('d/m/Y H:i')) . '</t></is></c></row>'
            . '<row r="4" ht="30" customHeight="1">' . $rows . '</row>';

        foreach ($logs as $index => $log) {
            $rowNumber = $index + 5;
            $rowStyle = $rowNumber % 2 === 0 ? 5 : 4;
            $numberStyle = $rowNumber % 2 === 0 ? 7 : 6;
            $values = [
                [$log->id, true, $numberStyle],
                [$log->user->name ?? 'N/A', false, $rowStyle],
                [$log->user->email ?? 'N/A', false, $rowStyle],
                [$log->shift_name ?? 'N/A', false, $rowStyle],
                [$log->check_in_at ? $log->check_in_at->format('d/m/Y H:i:s') : 'N/A', false, $rowStyle],
                [$log->check_out_at ? $log->check_out_at->format('d/m/Y H:i:s') : 'Đang trực', false, $rowStyle],
                [$log->total_minutes, true, $numberStyle],
                [$log->orders_handled_count, true, $numberStyle],
                [$log->total_revenue_handled, true, $numberStyle],
                [$log->status === 'active' ? 'Đang trực ca' : 'Đã kết thúc', false, $rowStyle],
                [$log->note ?? '', false, $rowStyle],
            ];

            $cells = '';
            foreach ($values as $columnIndex => [$value, $numeric, $style]) {
                $cells .= $cell($columnIndex + 1, $rowNumber, $value, $style, $numeric);
            }
            $worksheetRows .= '<row r="' . $rowNumber . '">' . $cells . '</row>';
        }

        $widths = [10, 24, 34, 24, 21, 21, 19, 20, 26, 19, 48];
        $worksheetColumns = '';
        foreach ($widths as $index => $width) {
            $number = $index + 1;
            $worksheetColumns .= '<col min="' . $number . '" max="' . $number . '" width="' . $width . '" customWidth="1"/>';
        }

        $worksheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<dimension ref="A1:' . $lastColumn . $lastRow . '"/>'
            . '<sheetViews><sheetView tabSelected="1" workbookViewId="0"><pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="21"/><cols>' . $worksheetColumns . '</cols>'
            . '<sheetData>' . $worksheetRows . '</sheetData>'
            . '<autoFilter ref="A4:' . $lastColumn . $lastRow . '"/>'
            . '<mergeCells count="1"><mergeCell ref="A1:' . $lastColumn . '1"/></mergeCells>'
            . '<pageMargins left="0.3" right="0.3" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0" paperSize="9"/>'
            . '</worksheet>';

        $temporaryFile = tempnam(sys_get_temp_dir(), 'karatedo-report-');
        if ($temporaryFile === false) {
            throw new RuntimeException('Không thể tạo tệp báo cáo Excel.');
        }

        $archive = new ZipArchive();
        $openResult = $archive->open($temporaryFile, ZipArchive::OVERWRITE);
        if ($openResult !== true) {
            @unlink($temporaryFile);
            throw new RuntimeException('Không thể tạo tệp Excel. Mã lỗi: ' . $openResult);
        }

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/>'
                . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                . '</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                . '</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                . '<sheets><sheet name="Báo cáo ca làm" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                . '</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
                . '<fonts count="3"><font><sz val="10"/><name val="Aptos"/><color rgb="FF243247"/></font>'
                . '<font><b/><sz val="18"/><color rgb="FFFFFFFF"/><name val="Aptos Display"/></font>'
                . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Aptos"/></font></fonts>'
                . '<fills count="5"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FF17365D"/><bgColor indexed="64"/></patternFill></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FFEAF1F8"/><bgColor indexed="64"/></patternFill></fill>'
                . '<fill><patternFill patternType="solid"><fgColor rgb="FFF5F8FC"/><bgColor indexed="64"/></patternFill></fill></fills>'
                . '<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
                . '<border><left style="thin"><color rgb="FFD5DFEA"/></left><right style="thin"><color rgb="FFD5DFEA"/></right>'
                . '<top style="thin"><color rgb="FFD5DFEA"/></top><bottom style="thin"><color rgb="FFD5DFEA"/></bottom><diagonal/></border></borders>'
                . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                . '<cellXfs count="8"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf>'
                . '<xf numFmtId="0" fontId="2" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
                . '<xf numFmtId="0" fontId="0" fillId="4" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
                . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
                . '<xf numFmtId="164" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
                . '</cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
            'xl/worksheets/sheet1.xml' => $worksheet,
        ];

        foreach ($files as $path => $contents) {
            if (!$archive->addFromString($path, $contents)) {
                $archive->close();
                @unlink($temporaryFile);
                throw new RuntimeException('Không thể ghi dữ liệu vào tệp Excel.');
            }
        }

        if (!$archive->close()) {
            @unlink($temporaryFile);
            throw new RuntimeException('Không thể hoàn tất tệp Excel.');
        }

        return response()->download($temporaryFile, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
