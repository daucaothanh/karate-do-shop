@extends('layouts.quan_tri')

@section('title', 'Quản lý Đơn hàng')

@section('content')
<div class="page-title">
    <div class="title_left">
        <h3><i class="fa-solid fa-cart-shopping text-danger mr-2"></i> QUẢN LÝ ĐƠN HÀNG SHOP</h3>
    </div>
</div>

<div class="clearfix"></div>

<!-- Status Quick Tabs -->
<div class="mb-3 d-flex flex-wrap">
    <a href="{{ route('admin.orders.index') }}" class="btn btn-sm mr-2 mb-2 {{ !request('status') && !request('return_requested') ? 'btn-dark font-weight-bold' : 'btn-outline-dark' }}">
        Tất cả đơn ({{ $statusCounts['all'] }})
    </a>
    <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="btn btn-sm mr-2 mb-2 {{ request('status') === 'pending' ? 'btn-warning font-weight-bold text-dark' : 'btn-outline-warning text-dark' }}">
        <i class="fa-solid fa-clock mr-1"></i> Chờ xử lý ({{ $statusCounts['pending'] }})
    </a>
    <a href="{{ route('admin.orders.index', ['status' => 'processing']) }}" class="btn btn-sm mr-2 mb-2 {{ request('status') === 'processing' ? 'btn-primary font-weight-bold' : 'btn-outline-primary' }}">
        <i class="fa-solid fa-box mr-1"></i> Đang xử lý / đóng gói ({{ $statusCounts['processing'] }})
    </a>
    <a href="{{ route('admin.orders.index', ['status' => 'shipping']) }}" class="btn btn-sm mr-2 mb-2 {{ request('status') === 'shipping' ? 'btn-info font-weight-bold' : 'btn-outline-info' }}">
        <i class="fa-solid fa-truck mr-1"></i> Đang giao hàng ({{ $statusCounts['shipping'] }})
    </a>
    <a href="{{ route('admin.orders.index', ['status' => 'completed']) }}" class="btn btn-sm mr-2 mb-2 {{ request('status') === 'completed' ? 'btn-success font-weight-bold' : 'btn-outline-success' }}">
        <i class="fa-solid fa-check-circle mr-1"></i> Hoàn thành ({{ $statusCounts['completed'] }})
    </a>
    <a href="{{ route('admin.orders.index', ['status' => 'refunded']) }}" class="btn btn-sm mr-2 mb-2 {{ request('status') === 'refunded' ? 'btn-info font-weight-bold' : 'btn-outline-info' }}">
        <i class="fa-solid fa-money-bill-transfer mr-1"></i> Đã hoàn tiền ({{ $statusCounts['refunded'] }})
    </a>
    <a href="{{ route('admin.orders.index', ['status' => 'cancelled']) }}" class="btn btn-sm mr-2 mb-2 {{ request('status') === 'cancelled' ? 'btn-danger font-weight-bold' : 'btn-outline-danger' }}">
        <i class="fa-solid fa-ban mr-1"></i> Đã hủy ({{ $statusCounts['cancelled'] }})
    </a>
    <a href="{{ route('admin.orders.index', ['return_requested' => 1]) }}" class="btn btn-sm mr-2 mb-2 {{ request('return_requested') ? 'btn-warning font-weight-bold text-dark' : 'btn-outline-warning text-dark' }}">
        <i class="fa-solid fa-rotate-left mr-1"></i> Yêu cầu hoàn hàng ({{ $statusCounts['return_requested'] }})
    </a>
</div>

<div class="x_panel">
    <div class="x_title">
        <h2><i class="fa-solid fa-user-check text-success mr-1"></i> Nhân viên đã duyệt đơn</h2>
        <div class="clearfix"></div>
    </div>
    <div class="x_content">
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
            <div class="btn-group mb-2" role="group" aria-label="Khoảng thời gian thống kê duyệt đơn">
                @foreach(['day' => 'Hôm nay', 'week' => 'Tuần này', 'month' => 'Tháng này'] as $period => $label)
                    <a href="{{ route('admin.orders.index', array_merge(request()->query(), ['approval_period' => $period, 'page' => null])) }}"
                       class="btn btn-sm {{ $approvalPeriod === $period ? 'btn-success font-weight-bold' : 'btn-outline-success' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            <div class="text-muted small mb-2">
                Kỳ thống kê: <strong>{{ $approvalPeriodRange }}</strong>
                <span class="mx-1">|</span>
                Tổng đã duyệt: <strong class="text-success">{{ $approvedCountInPeriod }}</strong> đơn
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-bordered table-hover mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Nhân viên</th>
                        <th class="text-center">Số đơn đã duyệt</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($approvalStaff as $staff)
                        <tr>
                            <td>{{ $staff->name }}</td>
                            <td class="text-center font-weight-bold text-success">{{ $approvedCountsByStaff->get($staff->id, 0) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="2" class="text-center text-muted">Chưa có nhân viên để thống kê.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <small class="text-muted d-block mt-2">Đơn được tính theo thời điểm duyệt lần đầu; đơn do hệ thống tự duyệt không tính vào nhân viên.</small>
    </div>
</div>

<div class="mb-3 d-flex flex-wrap align-items-center">
    <span class="font-weight-bold mr-2 mb-2">Đơn đã duyệt theo ca (mọi thời gian):</span>
    @foreach($shifts as $shift)
        <a href="{{ route('admin.orders.index', ['shift_name' => $shift->name, 'confirmed' => 1]) }}"
           class="btn btn-sm mr-2 mb-2 {{ request('shift_name') === $shift->name && request('confirmed') ? 'btn-success' : 'btn-outline-success' }}">
            {{ $shift->name }} ({{ $approvedCountsByShift[$shift->id] ?? 0 }})
        </a>
    @endforeach
</div>

<!-- Search and Filter Form -->
<div class="x_panel">
    <div class="x_content">
        <form method="GET" action="{{ route('admin.orders.index') }}" class="row align-items-end">
            @if(request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            @if(request('return_requested'))
                <input type="hidden" name="return_requested" value="1">
            @endif
            @if(request('confirmed'))
                <input type="hidden" name="confirmed" value="1">
            @endif
            <input type="hidden" name="approval_period" value="{{ $approvalPeriod }}">
            <div class="col-md-3 col-sm-6 form-group">
                <label class="font-weight-500">Mã đơn, tên khách, số điện thoại:</label>
                <input type="text" name="keyword" class="form-control" placeholder="Nhập từ khóa tìm kiếm..." value="{{ request('keyword') }}">
            </div>
            @if($isAdmin)
                <div class="col-md-2 col-sm-6 form-group">
                    <label class="font-weight-500">Ca làm việc:</label>
                    <select name="shift_name" class="form-control">
                        <option value="">-- Tất cả ca --</option>
                        @foreach($shifts as $sh)
                            <option value="{{ $sh->name }}" {{ request('shift_name') == $sh->name ? 'selected' : '' }}>{{ $sh->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-sm-6 form-group">
                    <label class="font-weight-500">Nhân viên xử lý:</label>
                    <select name="handled_by" class="form-control">
                        <option value="">-- Tất cả --</option>
                        @foreach($staffMembers as $st)
                            <option value="{{ $st->id }}" {{ request('handled_by') == $st->id ? 'selected' : '' }}>{{ $st->name }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="col-md-2 col-sm-6 form-group">
                    <label class="font-weight-500">Ca của bạn:</label>
                    <input type="text" class="form-control" value="{{ $shifts->first()->name ?? 'Chưa phân ca' }}" readonly>
                </div>
                <div class="col-md-2 col-sm-6 form-group">
                    <label class="font-weight-500">Tài khoản:</label>
                    <input type="text" class="form-control" value="{{ auth()->user()->name }}" readonly>
                </div>
            @endif
            <div class="col-md-2 col-sm-6 form-group">
                <label class="font-weight-500">Từ ngày:</label>
                <input type="date" name="from_date" class="form-control" value="{{ request('from_date') }}">
            </div>
            <div class="col-md-2 col-sm-6 form-group">
                <label class="font-weight-500">Đến ngày:</label>
                <input type="date" name="to_date" class="form-control" value="{{ request('to_date') }}">
            </div>
            <div class="col-md-1 col-sm-12 form-group">
                <button type="submit" class="btn btn-secondary btn-block">
                    <i class="fa-solid fa-filter"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Orders Table -->
<div class="x_panel">
    <div class="x_title">
        <h2><i class="fa-solid fa-list-check mr-1"></i> Danh sách đơn đặt hàng ({{ $orders->total() }} đơn)</h2>
        <div class="clearfix"></div>
    </div>
    <div class="x_content table-responsive">
        <table class="table table-custom table-hover">
            <thead>
                <tr>
                    <th>Mã Đơn</th>
                    <th>Khách hàng</th>
                    <th>Tổng tiền</th>
                    <th>Trạng thái đơn</th>
                    <th>Ca làm việc</th>
                    <th>Nhân viên phụ trách</th>
                    <th>Thời gian đặt</th>
                    <th width="140" class="text-center">Hành động</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                @php
                    $canApproveThisOrder = !$isAdmin
                        && auth()->user()->canApproveOrders()
                        && $assignedShiftId
                        && (
                            (int) $order->shift_id === (int) $assignedShiftId
                            || ($order->shift_id === null && $order->shift_name === ($shifts->first()->name ?? null))
                        );
                @endphp
                <tr>
                    <td class="font-weight-bold text-dark">
                        <a href="{{ route('admin.orders.show', $order->id) }}">#{{ $order->id }}</a>
                    </td>
                    <td>
                        <strong>{{ $order->shippingAddress->fullname ?? ($order->user->name ?? 'Khách vãng lai') }}</strong>
                        <div class="small text-muted"><i class="fa-solid fa-phone mr-1"></i> {{ $order->shippingAddress->phone ?? ($order->user->phone_number ?? '') }}</div>
                    </td>
                    <td class="font-weight-bold text-danger font-size-16">
                        <div>{{ number_format($order->total_price, 0, ',', '.') }} ₫</div>
                        @php $pm = $order->payment->payment_method ?? 'COD'; @endphp
                        <div class="mt-1 font-weight-normal" style="font-size: 11px;">
                            @if(str_contains($pm, 'MoMo'))
                                <span class="badge text-white" style="background:#d82d8b;">MoMo Pay</span>
                            @elseif(str_contains($pm, 'VNPAY'))
                                <span class="badge badge-primary">VNPAY-QR</span>
                            @elseif(str_contains($pm, 'ZaloPay'))
                                <span class="badge badge-info" style="background:#008fe5;">ZaloPay</span>
                            @elseif(str_contains($pm, 'VietQR') || str_contains($pm, 'Banking'))
                                <span class="badge badge-danger">VietQR MB</span>
                            @elseif(str_contains($pm, 'Thẻ') || str_contains($pm, 'CARD'))
                                <span class="badge badge-dark">Thẻ QT</span>
                            @else
                                <span class="badge badge-secondary">COD</span>
                            @endif

                            @if($order->refunded_at)
                                <i class="fa-solid fa-rotate-left text-info ml-1" title="Đã hoàn tiền"></i>
                            @elseif($order->payment && $order->payment->status === 'completed')
                                <i class="fa-solid fa-circle-check text-success ml-1" title="Đã thanh toán"></i>
                            @else
                                <i class="fa-solid fa-clock text-warning ml-1" title="Chưa thanh toán"></i>
                            @endif
                        </div>
                    </td>
                    <td>
                        @if($order->status === 'pending')
                            <span class="badge-status badge-pending"><i class="fa-solid fa-clock mr-1"></i> Chờ xử lý</span>
                        @elseif($order->status === 'processing')
                            <span class="badge-status badge-processing"><i class="fa-solid fa-box mr-1"></i> Đang đóng gói</span>
                        @elseif($order->status === 'shipping')
                            <span class="badge-status badge-shipping"><i class="fa-solid fa-truck mr-1"></i> Đang giao</span>
                        @elseif($order->status === 'refunded' || $order->refunded_at)
                            <span class="badge badge-info"><i class="fa-solid fa-money-bill-transfer mr-1"></i> Đã hoàn tiền</span>
                        @elseif($order->status === 'completed')
                            <span class="badge-status badge-completed"><i class="fa-solid fa-check mr-1"></i> Hoàn thành</span>
                        @elseif($order->status === 'cancelled')
                            <span class="badge-status badge-cancelled"><i class="fa-solid fa-xmark mr-1"></i> Đã hủy</span>
                        @else
                            <span class="badge badge-secondary">{{ $order->status }}</span>
                        @endif
                        @if($order->customer_received_at)
                            <div class="mt-1"><span class="badge badge-success"><i class="fa-solid fa-box-open mr-1"></i> Khách đã nhận sản phẩm</span></div>
                        @endif
                        @if($order->status === 'refunded' || $order->refunded_at)
                            <div class="mt-1"><span class="badge badge-success"><i class="fa-solid fa-box-open mr-1"></i> Shop đã nhận hàng hoàn</span></div>
                        @elseif($order->return_requested_at)
                            <div class="mt-1"><span class="badge badge-warning text-dark"><i class="fa-solid fa-rotate-left mr-1"></i> Yêu cầu hoàn hàng</span></div>
                        @endif
                    </td>
                    <td>
                        @if($order->shift_name)
                            <span class="badge badge-light border text-dark font-weight-500">{{ $order->shift_name }}</span>
                        @else
                            <span class="text-muted small">Tự động</span>
                        @endif
                    </td>
                    <td>
                        @if($order->handledByStaff)
                            <span class="text-dark font-weight-bold"><i class="fa-solid fa-user-check text-success mr-1"></i> {{ $order->handledByStaff->name }}</span>
                        @else
                            <span class="text-muted small">Chưa phân công</span>
                        @endif
                    </td>
                    <td>
                        <small class="text-muted">{{ $order->created_at->format('d/m/Y H:i') }}</small>
                    </td>
                    <td class="text-center">
                        <a href="{{ route('admin.orders.show', $order->id) }}" class="btn btn-sm {{ $canApproveThisOrder ? 'btn-danger' : 'btn-info' }} btn-sm-action" title="{{ $canApproveThisOrder ? 'Xử lý & Duyệt đơn' : 'Xem chi tiết đơn' }}">
                            @if($canApproveThisOrder)
                                <i class="fa-solid fa-pen-to-square"></i> Duyệt
                            @else
                                <i class="fa-solid fa-eye"></i> Xem
                            @endif
                        </a>
                        <a href="{{ route('admin.orders.invoice', $order->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary btn-sm-action" title="In phiếu giao">
                            <i class="fa-solid fa-print"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="fa-solid fa-inbox fa-2x mb-2 d-block"></i>
                        Không có đơn hàng nào theo điều kiện lọc này.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>

        <!-- Pagination -->
        <div class="d-flex justify-content-between align-items-center mt-3">
            <div class="text-muted small">
                Hiển thị {{ $orders->firstItem() ?? 0 }} đến {{ $orders->lastItem() ?? 0 }} trong tổng số {{ $orders->total() }} đơn hàng
            </div>
            <div>
                {{ $orders->links('pagination::bootstrap-4') }}
            </div>
        </div>
    </div>
</div>
@endsection
