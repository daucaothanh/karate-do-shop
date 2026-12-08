@extends('layouts.quan_tri')

@section('title', 'Thêm mới Nhân viên / Tài khoản')

@section('content')
<div class="page-title">
    <div class="title_left">
        <h3><i class="fa-solid fa-user-plus text-danger mr-2"></i> THÊM MỚI NHÂN VIÊN / TÀI KHOẢN</h3>
    </div>
    <div class="title_right text-right">
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-arrow-left mr-1"></i> Quay lại danh sách
        </a>
    </div>
</div>

<div class="clearfix"></div>

<div class="x_panel">
    <div class="x_title">
        <h2>Thông tin tài khoản</h2>
        <div class="clearfix"></div>
    </div>
    <div class="x_content">
        <form action="{{ route('admin.users.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="row">
                <div class="col-md-8 col-sm-12">
                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold">Họ và tên <span class="text-danger">*</span>:</label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" placeholder="Nguyễn Văn A" value="{{ old('name') }}" required autofocus>
                            @error('name') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>

                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold">Địa chỉ Email <span class="text-danger">*</span>:</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" placeholder="staff@gmail.com" value="{{ old('email') }}" required>
                            @error('email') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold">Mật khẩu ban đầu <span class="text-danger">*</span>:</label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Tối thiểu 6 ký tự" required>
                            @error('password') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>

                        <div class="col-md-6 form-group mb-3">
                            <label class="font-weight-bold">Số điện thoại liên hệ <span class="text-danger">*</span>:</label>
                            <input type="text" name="phone_number" class="form-control @error('phone_number') is-invalid @enderror" placeholder="09xxxxxxxx" value="{{ old('phone_number') }}" required>
                            @error('phone_number') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="font-weight-bold">Địa chỉ cư trú <span class="text-danger">*</span>:</label>
                        <input type="text" name="address" class="form-control @error('address') is-invalid @enderror" placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/thành phố..." value="{{ old('address') }}" required>
                        @error('address') <span class="text-danger small">{{ $message }}</span> @enderror
                    </div>
                </div>

                <!-- Right Column: Role, Status, Avatar -->
                <div class="col-md-4 col-sm-12">
                    <div class="card p-3 bg-light border mb-3">
                        <h6 class="font-weight-bold text-dark mb-3"><i class="fa-solid fa-user-shield text-danger mr-1"></i> Phân quyền & Trạng thái</h6>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold">Vai trò trong hệ thống <span class="text-danger">*</span>:</label>
                            <select name="role_id" id="userRoleSelect" class="form-control font-weight-bold @error('role_id') is-invalid @enderror" required>
                                <option value="" disabled {{ old('role_id') ? '' : 'selected' }}>-- Chọn vai trò --</option>
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}" data-role="{{ $role->name }}" {{ old('role_id') == $role->id ? 'selected' : '' }}>
                                        {{ $role->name === 'admin' ? '🛡️ Quản trị viên (Admin - Toàn quyền)' : ($role->name === 'staff' ? '👔 Nhân viên bán hàng (Staff)' : '👤 Khách hàng (Customer)') }}
                                    </option>
                                @endforeach
                            </select>
                            @error('role_id') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label class="font-weight-bold" id="defaultShiftLabel">Ca làm việc cố định (Dành cho nhân viên):</label>
                            <select name="default_shift_id" id="defaultShiftSelect" class="form-control @error('default_shift_id') is-invalid @enderror">
                                <option value="">-- Chọn ca làm việc --</option>
                                @foreach($shifts as $shift)
                                    <option value="{{ $shift->id }}" {{ old('default_shift_id') == $shift->id ? 'selected' : '' }}>
                                        ⏰ {{ $shift->name }} ({{ \Carbon\Carbon::parse($shift->start_time)->format('H:i') }} - {{ \Carbon\Carbon::parse($shift->end_time)->format('H:i') }})
                                    </option>
                                @endforeach
                            </select>
                            @error('default_shift_id') <span class="text-danger small">{{ $message }}</span> @enderror
                            <small class="text-muted d-block mt-1"><i class="fa-solid fa-circle-info"></i> Nhân viên chỉ có quyền chấm công và duyệt đơn khi đúng ca này.</small>
                        </div>

                        <div class="form-group mb-0">
                            <label class="font-weight-bold">Trạng thái tài khoản <span class="text-danger">*</span>:</label>
                            <select name="status" class="form-control @error('status') is-invalid @enderror" required>
                                <option value="" disabled {{ old('status') ? '' : 'selected' }}>-- Chọn trạng thái --</option>
                                <option value="active" {{ old('status') === 'active' ? 'selected' : '' }}>✅ Hoạt động ngay</option>
                                <option value="pending" {{ old('status') === 'pending' ? 'selected' : '' }}>⏳ Chờ kích hoạt</option>
                                <option value="banned" {{ old('status') === 'banned' ? 'selected' : '' }}>🚫 Tạm khóa</option>
                            </select>
                            @error('status') <span class="text-danger small">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <div class="card p-3 bg-light border">
                        <h6 class="font-weight-bold text-dark mb-2"><i class="fa-solid fa-image text-info mr-1"></i> Ảnh đại diện (Avatar) <span class="text-danger">*</span></h6>
                        <div class="custom-file mb-3">
                            <input type="file" name="avatar" class="custom-file-input @error('avatar') is-invalid @enderror" id="userAvatarInput" accept="image/jpeg,image/png,image/webp" onchange="previewImages(this, 'user-avatar-preview')" required>
                            <label class="custom-file-label" for="userAvatarInput">Chọn ảnh...</label>
                        </div>
                        @error('avatar') <span class="text-danger small d-block">{{ $message }}</span> @enderror
                        <div id="user-avatar-preview" class="d-flex flex-wrap mt-2"></div>
                    </div>
                </div>
            </div>

            <hr class="my-4">

            <div class="text-right">
                <a href="{{ route('admin.users.index') }}" class="btn btn-light border mr-2">Hủy bỏ</a>
                <button type="submit" class="btn btn-karate px-4 font-weight-bold">
                    <i class="fa-solid fa-save mr-1"></i> TẠO TÀI KHOẢN
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const roleSelect = document.getElementById('userRoleSelect');
        const shiftSelect = document.getElementById('defaultShiftSelect');
        const shiftLabel = document.getElementById('defaultShiftLabel');

        function updateShiftRequirement() {
            const selectedRole = roleSelect.options[roleSelect.selectedIndex];
            const isStaff = selectedRole && selectedRole.dataset.role === 'staff';
            shiftSelect.required = Boolean(isStaff);
            shiftLabel.innerHTML = 'Ca làm việc cố định (Dành cho nhân viên)' +
                (isStaff ? ' <span class="text-danger">*</span>' : ':');
        }

        roleSelect.addEventListener('change', updateShiftRequirement);
        updateShiftRequirement();
    })();
</script>
@endpush
