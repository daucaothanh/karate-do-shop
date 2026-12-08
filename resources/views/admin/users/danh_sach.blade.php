@extends('layouts.quan_tri')

@section('title', 'Quản lý Tài khoản & Nhân viên')

@section('content')
{{-- Trang này hiển thị danh sách khách hàng, nhân viên và quản trị viên. --}}
<div class="page-title">
    <div class="title_left">
        <h3><i class="fa-solid fa-users-gear text-danger mr-2"></i> QUẢN LÝ TÀI KHOẢN & NHÂN VIÊN</h3>
    </div>
    <div class="title_right text-right">
        <a href="{{ route('admin.users.create') }}" class="btn btn-karate">
            <i class="fa-solid fa-user-plus mr-1"></i> Thêm nhân viên / tài khoản
        </a>
    </div>
</div>

<div class="clearfix"></div>

<!-- Khu vực tìm kiếm và lọc danh sách theo từ khóa, vai trò, trạng thái. -->
<div class="x_panel">
    <div class="x_content">
        <form method="GET" action="{{ route('admin.users.index') }}" class="row align-items-end">
            <div class="col-md-4 col-sm-12 form-group">
                <label class="font-weight-500">Tìm kiếm theo từ khóa:</label>
                <input type="text" name="keyword" class="form-control" placeholder="Tên, email hoặc số điện thoại..." value="{{ request('keyword') }}">
            </div>
            <div class="col-md-3 col-sm-6 form-group">
                <label class="font-weight-500">Vai trò tài khoản:</label>
                <select name="role" class="form-control">
                    <option value="">-- Tất cả vai trò --</option>
                    @foreach($roles as $r)
                        <option value="{{ $r->name }}" {{ request('role') == $r->name ? 'selected' : '' }}>
                            {{ ucfirst($r->name) }} ({{ $r->name === 'admin' ? 'Quản trị viên' : ($r->name === 'staff' ? 'Nhân viên' : 'Khách hàng') }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-sm-6 form-group">
                <label class="font-weight-500">Trạng thái hoạt động:</label>
                <select name="status" class="form-control">
                    <option value="">-- Tất cả trạng thái --</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Hoạt động bình thường</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Chờ kích hoạt</option>
                    <option value="banned" {{ request('status') === 'banned' ? 'selected' : '' }}>Đang bị khóa</option>
                </select>
            </div>
            <div class="col-md-2 col-sm-12 form-group">
                <button type="submit" class="btn btn-secondary btn-block">
                    <i class="fa-solid fa-filter mr-1"></i> Lọc
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Danh sách tài khoản được chia riêng theo từng vai trò. -->
<div class="x_panel">
    <div class="x_title">
        <h2><i class="fa-solid fa-list mr-1"></i> Danh sách tài khoản ({{ $totalUsers }} tài khoản)</h2>
        <div class="clearfix"></div>
    </div>
    <div class="x_content">
        <div class="row">
            @foreach($roleGroups as $roleName => $group)
                @php($roleUsers = $usersByRole[$roleName])
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card h-100 shadow-sm">
                        <div class="card-header bg-white d-flex justify-content-between align-items-center">
                            <h5 class="mb-0 text-{{ $group['color'] }}">
                                <i class="fa-solid {{ $group['icon'] }} mr-2"></i>{{ $group['label'] }}
                            </h5>
                            <span class="badge badge-{{ $group['color'] }}">{{ $roleUsers->total() }}</span>
                        </div>

                        <div class="card-body p-0">
                            @forelse($roleUsers as $u)
                                <div class="p-3 border-bottom">
                                    <div class="d-flex align-items-center mb-2">
                                        @if($u->avatar)
                                            <img src="{{ asset($u->avatar) }}" class="rounded-circle mr-2" style="width: 42px; height: 42px; object-fit: cover;" alt="{{ $u->name }}">
                                        @else
                                            <img src="https://ui-avatars.com/api/?name={{ urlencode($u->name) }}&background=2A3F54&color=fff&size=50" class="rounded-circle mr-2" style="width: 42px; height: 42px;" alt="{{ $u->name }}">
                                        @endif
                                        <div style="min-width: 0;">
                                            <strong class="text-dark">{{ $u->name }}</strong>
                                            @if($u->id === auth()->id())
                                                <span class="badge badge-light border text-danger">(Bạn)</span>
                                            @endif
                                            <div class="small text-muted text-break">{{ $u->email }}</div>
                                        </div>
                                    </div>

                                    <div class="small mb-2">
                                        <div><i class="fa-solid fa-phone mr-1 text-muted"></i>{{ $u->phone_number ?: 'Chưa cập nhật số điện thoại' }}</div>
                                        @if($roleName === 'staff' && $u->defaultShift)
                                            <div class="mt-1">
                                                <span class="badge badge-info"><i class="fa-regular fa-clock mr-1"></i>{{ $u->defaultShift->name }}</span>
                                            </div>
                                        @endif
                                        <div class="mt-1">
                                            @if($u->status === 'active')
                                                <span class="badge-status badge-active">Hoạt động</span>
                                            @elseif($u->status === 'banned')
                                                <span class="badge-status badge-banned">Đã bị khóa</span>
                                            @else
                                                <span class="badge-status badge-pending">Chờ kích hoạt</span>
                                            @endif
                                            <span class="text-muted ml-1">
                                                <i class="fa-regular fa-calendar mr-1"></i>{{ $u->created_at->format('d/m/Y') }}
                                                <i class="fa-regular fa-clock ml-1 mr-1"></i>{{ $u->created_at->format('H:i') }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center">
                                        @if($u->id !== auth()->id())
                                            <form action="{{ route('admin.users.toggle', $u->id) }}" method="POST" class="d-inline mr-1">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm {{ $u->status === 'active' ? 'btn-outline-warning' : 'btn-outline-success' }} btn-sm-action" title="{{ $u->status === 'active' ? 'Khóa tài khoản' : 'Mở khóa' }}">
                                                    <i class="fa-solid {{ $u->status === 'active' ? 'fa-lock' : 'fa-lock-open' }}"></i>
                                                </button>
                                            </form>
                                        @endif

                                        <a href="{{ route('admin.users.edit', $u->id) }}" class="btn btn-sm btn-warning btn-sm-action mr-1" title="Chỉnh sửa">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>

                                        @if($u->id !== auth()->id())
                                            <form action="{{ route('admin.users.destroy', $u->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Bạn có chắc chắn muốn xóa tài khoản này?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger btn-sm-action" title="Xóa">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-5 text-muted">
                                    <i class="fa-solid fa-user-slash fa-2x mb-2 d-block"></i>
                                    Chưa có {{ mb_strtolower($group['label']) }} phù hợp.
                                </div>
                            @endforelse
                        </div>

                        @if($roleUsers->hasPages())
                            <div class="card-footer bg-white">
                                {{ $roleUsers->links('pagination::bootstrap-4') }}
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <div class="text-muted small">
            Tổng cộng {{ $totalUsers }} tài khoản phù hợp với điều kiện tìm kiếm.
        </div>
    </div>
</div>
@endsection
