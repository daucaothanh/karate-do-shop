@extends('layouts.khach_hang')

@section('title', 'Quên mật khẩu')

@section('breadcrumb', 'Quên mật khẩu')

@section('content')
    <div class="container">
        <h2>Quên mật khẩu</h2>
        <p>Nhập email Gmail chính chủ của bạn. Hệ thống sẽ tạo tài khoản nếu email chưa đăng ký và gửi mật khẩu tạm thời đến email này.</p>
        <div class="ltn__myaccount-tab-content-inner pb-70">
            <div class="ltn__form-box">
                @if (session('success'))
                    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
                @endif
                <form action="{{route('password.email')}}" method="POST" >
                    @csrf
                    <fieldset>
                        <div class="row">
                            <div class="col-md-12">
                                <input type="email" name="email" value="{{ old('email') }}" placeholder="Nhập email của bạn" required>
                                @error('email')
                                    <div class="alert alert-danger">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </fieldset>
                    <div class="btn-wrapper">
                        <button type="submit" class="theme-btn-1 btn btn-black text-uppercase">
                            Gửi mật khẩu tạm thời
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection