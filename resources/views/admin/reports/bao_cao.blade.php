@extends('layouts.quan_tri')

@section('title', 'Báo cáo Doanh thu & Kinh doanh')

@section('content')
<div class="page-title">
    <div class="title_left">
        <h3><i class="fa-solid fa-chart-pie text-danger mr-2"></i> BÁO CÁO DOANH THU & KINH DOANH CAO CẤP</h3>
    </div>
    <div class="title_right text-right">
        <a href="{{ route('admin.reports.export.sales', request()->query()) }}" class="btn btn-outline-success font-weight-bold mr-1">
            <i class="fa-solid fa-file-excel mr-1"></i> Xuất file Excel
        </a>
        <button onclick="window.print()" class="btn btn-outline-dark font-weight-bold">
            <i class="fa-solid fa-print mr-1"></i> In báo cáo
        </button>
    </div>
</div>

<div class="clearfix"></div>

@php
    $reportDetailsUrl = route('admin.reports.index', request()->except('payment_type')) . '#order-details';
    $orderStatusLabels = [
        'pending' => 'Chờ xử lý',
        'processing' => 'Đang xử lý',
        'shipping' => 'Đang giao hàng',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ];
@endphp

<!-- Date Filter Panel -->
<div class="x_panel">
    <div class="x_content">
        <form method="GET" action="{{ route('admin.reports.index') }}" class="row align-items-end">
            <div class="col-md-3 col-sm-6 form-group">
                <label class="font-weight-500">Từ ngày:</label>
                <input type="date" name="from_date" class="form-control" value="{{ $fromDate }}">
            </div>
            <div class="col-md-3 col-sm-6 form-group">
                <label class="font-weight-500">Đến ngày:</label>
                <input type="date" name="to_date" class="form-control" value="{{ $toDate }}">
            </div>
            @if($isAdmin)
                <div class="col-md-3 col-sm-6 form-group">
                    <label class="font-weight-500">Nhân viên:</label>
                    <select name="staff_id" class="form-control">
                        <option value="">Tất cả nhân viên</option>
                        @foreach($staffMembers as $staff)
                            <option value="{{ $staff->id }}" @selected(request('staff_id') == $staff->id)>{{ $staff->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 col-sm-6 form-group">
                    <label class="font-weight-500">Ca làm việc:</label>
                    <select name="shift_id" class="form-control">
                        <option value="">Tất cả ca</option>
                        @foreach($shifts as $shift)
                            <option value="{{ $shift->id }}" @selected(request('shift_id') == $shift->id)>{{ $shift->name }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="col-md-3 col-sm-6 form-group">
                    <label class="font-weight-500">Tài khoản nhân viên:</label>
                    <input type="text" class="form-control" value="{{ auth()->user()->name }}" readonly>
                </div>
                <div class="col-md-3 col-sm-6 form-group">
                    <label class="font-weight-500">Ca được phân công:</label>
                    <input type="text" class="form-control" value="{{ $shifts->first()->name ?? 'Chưa được phân ca' }}" readonly>
                </div>
            @endif
            <div class="col-md-12 col-sm-12 form-group">
                <button type="submit" class="btn btn-karate btn-block font-weight-bold">
                    <i class="fa-solid fa-chart-simple mr-1"></i> XEM BÁO CÁO THEO CA / NHÂN VIÊN
                </button>
            </div>
        </form>
    </div>
</div>

@if(!$isAdmin)
    <div class="alert alert-info">
        Báo cáo được giới hạn theo tài khoản <strong>{{ auth()->user()->name }}</strong>
        và ca làm việc được phân công. Các bộ lọc của quản trị viên không áp dụng cho tài khoản nhân viên.
    </div>
@endif

<!-- Summary KPI Row -->
<div class="row tile_count">
    <div class="col-md-4 col-sm-6">
        <a href="{{ $reportDetailsUrl }}" class="kpi-card kpi-green d-block" title="Bấm để xem danh sách đơn trong kỳ" style="color: inherit; text-decoration: none; cursor: pointer;">
            <div class="kpi-icon"><i class="fa-solid fa-sack-dollar"></i></div>
            <div class="kpi-content">
                <div class="kpi-title">DOANH THU TRONG KỲ</div>
                <div class="kpi-value">{{ number_format($totalRevenuePeriod, 0, ',', '.') }} <small style="font-size: 14px;">₫</small></div>
                <div class="kpi-desc text-muted">Từ {{ \Carbon\Carbon::parse($fromDate)->format('d/m/Y') }} đến {{ \Carbon\Carbon::parse($toDate)->format('d/m/Y') }}</div>
            </div>
        </a>
    </div>

    <div class="col-md-4 col-sm-6">
        <a href="{{ $reportDetailsUrl }}" class="kpi-card kpi-blue d-block" title="Bấm để xem danh sách đơn trong kỳ" style="color: inherit; text-decoration: none; cursor: pointer;">
            <div class="kpi-icon"><i class="fa-solid fa-cart-shopping"></i></div>
            <div class="kpi-content">
                <div class="kpi-title">TỔNG SỐ ĐƠN HÀNG</div>
                <div class="kpi-value">{{ $totalOrdersPeriod }} <small style="font-size: 14px;">đơn</small></div>
                <div class="kpi-desc text-muted">Các đơn phát sinh trong kỳ</div>
            </div>
        </a>
    </div>

    <div class="col-md-4 col-sm-12">
        <a href="{{ $reportDetailsUrl }}" class="kpi-card kpi-orange d-block" title="Bấm để xem danh sách đơn trong kỳ" style="color: inherit; text-decoration: none; cursor: pointer;">
            <div class="kpi-icon"><i class="fa-solid fa-calculator"></i></div>
            <div class="kpi-content">
                <div class="kpi-title">GIÁ TRỊ TRUNG BÌNH / ĐƠN</div>
                <div class="kpi-value">
                    {{ $totalOrdersPeriod > 0 ? number_format($totalRevenuePeriod / $totalOrdersPeriod, 0, ',', '.') : 0 }} <small style="font-size: 14px;">₫</small>
                </div>
                <div class="kpi-desc text-muted">Hiệu quả đơn hàng</div>
            </div>
        </a>
    </div>
</div>

<!-- Payment Method Summary -->
<div class="row">
    <div class="col-md-6 col-sm-12">
        <a href="{{ route('admin.reports.index', array_merge(request()->except('payment_type'), ['payment_type' => 'cash'])) }}#order-details" class="kpi-card kpi-green d-block" title="Bấm để xem các đơn tiền mặt/COD" style="color: inherit; text-decoration: none; cursor: pointer;">
            <div class="kpi-icon"><i class="fa-solid fa-money-bill-wave"></i></div>
            <div class="kpi-content">
                <div class="kpi-title">TỔNG TIỀN MẶT</div>
                <div class="kpi-value">{{ number_format($cashRevenuePeriod, 0, ',', '.') }} <small style="font-size: 14px;">₫</small></div>
                <div class="kpi-desc text-muted">Các đơn COD / tiền mặt trong kỳ</div>
            </div>
        </a>
    </div>

    <div class="col-md-6 col-sm-12">
        <a href="{{ route('admin.reports.index', array_merge(request()->except('payment_type'), ['payment_type' => 'banking'])) }}#order-details" class="kpi-card kpi-blue d-block" title="Bấm để xem các đơn chuyển khoản" style="color: inherit; text-decoration: none; cursor: pointer;">
            <div class="kpi-icon"><i class="fa-solid fa-building-columns"></i></div>
            <div class="kpi-content">
                <div class="kpi-title">TỔNG TIỀN CHUYỂN KHOẢN</div>
                <div class="kpi-value">{{ number_format($bankingRevenuePeriod, 0, ',', '.') }} <small style="font-size: 14px;">₫</small></div>
                <div class="kpi-desc text-muted">Các đơn chuyển khoản trong kỳ</div>
            </div>
        </a>
    </div>
</div>

<!-- Sales Trend Chart -->
<div class="row">
    <div class="col-12">
        <div class="x_panel">
            <div class="x_title">
                <h2><i class="fa-solid fa-chart-line mr-1"></i> Biểu đồ diễn biến doanh thu theo ngày</h2>
                <div class="clearfix"></div>
            </div>
            <div class="x_content">
                @if(count($dates) > 0)
                    <canvas id="periodSalesChart" style="min-height: 280px; width: 100%;"></canvas>
                @else
                    <p class="text-muted text-center py-4">Chưa có phát sinh doanh thu trong khoảng thời gian này.</p>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Row: Shift Breakdown & Staff Leaderboard -->
<div class="row">
    <!-- Performance by Shift -->
    <div class="col-md-6 col-sm-12">
        <div class="x_panel">
            <div class="x_title">
                <h2><i class="fa-solid fa-business-time mr-1"></i> Doanh số theo Ca làm việc</h2>
                <div class="clearfix"></div>
            </div>
            <div class="x_content table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="bg-light">
                        <tr>
                            <th>Ca làm việc</th>
                            <th class="text-center">Số đơn</th>
                            <th class="text-right">Tổng doanh số</th>
                            <th class="text-right">Tiền mặt</th>
                            <th class="text-right">Tiền CK</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($shiftReports as $sr)
                        <tr>
                            <td class="font-weight-bold text-dark">
                                @if($sr->shift_id)
                                    <a href="{{ route('admin.reports.index', array_merge(request()->except(['staff_id', 'payment_type']), ['shift_id' => $sr->shift_id])) }}#order-details">{{ $sr->shift_name }}</a>
                                @else
                                    {{ $sr->shift_name }}
                                @endif
                            </td>
                            <td class="text-center font-weight-bold text-primary">{{ $sr->total_orders }} đơn</td>
                            <td class="text-right font-weight-bold text-danger">{{ number_format($sr->total_revenue, 0, ',', '.') }} ₫</td>
                            <td class="text-right font-weight-bold text-success">{{ number_format($sr->cash_revenue, 0, ',', '.') }} ₫</td>
                            <td class="text-right font-weight-bold text-primary">{{ number_format($sr->banking_revenue, 0, ',', '.') }} ₫</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-3">Chưa có dữ liệu đơn theo ca.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Staff Performance Leaderboard -->
    <div class="col-md-6 col-sm-12">
        <div class="x_panel">
            <div class="x_title">
                <h2><i class="fa-solid fa-trophy text-warning mr-1"></i> Hiệu suất nhân viên xử lý đơn</h2>
                <div class="clearfix"></div>
            </div>
            <div class="x_content table-responsive">
                <table class="table table-bordered table-hover">
                    <thead class="bg-light">
                        <tr>
                            <th>Nhân viên</th>
                            <th class="text-center">Đơn đã duyệt</th>
                            <th class="text-right">Doanh số phụ trách</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($staffPerformances as $sp)
                        <tr>
                            <td>
                                <a href="{{ route('admin.reports.index', array_merge(request()->except(['shift_id', 'payment_type']), ['staff_id' => $sp->id])) }}#order-details">
                                    <strong>{{ $sp->name }}</strong>
                                </a>
                                <div class="small text-muted">{{ $sp->role->name ?? '' }}</div>
                            </td>
                            <td class="text-center font-weight-bold text-primary">{{ $sp->total_orders_handled }} đơn</td>
                            <td class="text-right font-weight-bold text-danger">{{ number_format($sp->total_revenue_handled ?? 0, 0, ',', '.') }} ₫</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-3">Chưa có dữ liệu nhân viên.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row" id="order-details">
    <div class="col-12">
        <div class="x_panel">
            <div class="x_title">
                <h2><i class="fa-solid fa-receipt mr-1"></i> Chi tiết đơn hàng trong kỳ ({{ $orderDetails->count() }} đơn)</h2>
                @if($paymentType)
                    <a href="{{ $reportDetailsUrl }}" class="btn btn-sm btn-outline-secondary pull-right">Bỏ lọc thanh toán</a>
                @endif
                <div class="clearfix"></div>
            </div>
            <div class="x_content table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Ngày đặt</th>
                            <th>Nhân viên xử lý</th>
                            <th>Ca làm việc</th>
                            <th>Thanh toán</th>
                            <th class="text-right">Số tiền</th>
                            <th>Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orderDetails as $order)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $order->id) }}" class="font-weight-bold">#{{ $order->id }}</a></td>
                                <td>{{ $order->created_at->format('d/m/Y H:i') }}</td>
                                <td>{{ $order->handledByStaff->name ?? 'Chưa ghi nhận' }}</td>
                                <td>{{ $order->shift_name ?? 'Chưa gán' }}</td>
                                <td>{{ $order->payment->payment_method ?? 'COD' }}</td>
                                <td class="text-right font-weight-bold">{{ number_format($order->payment->amount ?? $order->total_price, 0, ',', '.') }} ₫</td>
                                <td>{{ $orderStatusLabels[$order->status] ?? $order->status }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">Không có đơn hàng phù hợp với bộ lọc hiện tại.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Top Selling Products in Period -->
<div class="row">
    <div class="col-12">
        <div class="x_panel">
            <div class="x_title">
                <h2><i class="fa-solid fa-fire text-danger mr-1"></i> Top 10 sản phẩm võ thuật bán chạy trong kỳ</h2>
                <div class="clearfix"></div>
            </div>
            <div class="x_content table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th width="40">STT</th>
                            <th>Tên sản phẩm võ thuật</th>
                            <th>Danh mục</th>
                            <th class="text-right">Giá bán</th>
                            <th class="text-center">Số lượng bán ra</th>
                            <th class="text-right">Ước tính doanh thu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topProducts as $idx => $tp)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td class="font-weight-bold text-dark">{{ $tp->name }}</td>
                            <td><span class="badge badge-light border">{{ $tp->category->name ?? 'N/A' }}</span></td>
                            <td class="text-right font-weight-bold">{{ number_format($tp->price, 0, ',', '.') }} ₫</td>
                            <td class="text-center font-weight-bold text-primary">{{ $tp->total_sold ?? 0 }} {{ $tp->unit }}</td>
                            <td class="text-right font-weight-bold text-danger">{{ number_format(($tp->total_sold ?? 0) * $tp->price, 0, ',', '.') }} ₫</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-3">Chưa có dữ liệu bán hàng trong kỳ này.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if(count($dates) > 0)
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('periodSalesChart').getContext('2d');
        const dates = @json($dates);
        const revenues = @json($revenues);
        const orderCounts = @json($orderCounts);

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: dates,
                datasets: [
                    {
                        label: 'Doanh thu (VNĐ)',
                        data: revenues,
                        backgroundColor: '#d32f2f',
                        yAxisID: 'y',
                    },
                    {
                        label: 'Số lượng đơn',
                        data: orderCounts,
                        type: 'line',
                        borderColor: '#3498db',
                        borderWidth: 3,
                        yAxisID: 'y1',
                        tension: 0.2
                    }
                ]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        position: 'left',
                        ticks: {
                            callback: function(val) {
                                return new Intl.NumberFormat('vi-VN', { notation: 'compact' }).format(val) + ' ₫';
                            }
                        }
                    },
                    y1: {
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
    });
</script>
@endif
@endpush
