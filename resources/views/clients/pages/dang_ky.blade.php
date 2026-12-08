@extends('layouts.khach_hang')

@section('title', 'Dang ky')

@section('breadcrumb', 'Dang ky')

@section('content')
 <div class="ltn__login-area pb-110">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="section-title-area text-center">
                            <h1 class="section-title">Dang ky <br>Tai khoan cua ban</h1>
                            <p>Tao tai khoan de mua sam vo phuc va dung cu Karate-Do thuan tien hon.<br>
                                Shop se ho tro ban theo doi don hang va nhan tu van nhanh chong.</p>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-lg-6 offset-lg-3">
                        <div class="account-login-inner">
                            @if (session('success'))
                                <div class="alert alert-success" role="alert">
                                    {{ session('success') }}
                                </div>
                            @endif
                            @if (session('info'))
                                <div class="alert alert-info" role="alert">
                                    {{ session('info') }}
                                </div>
                            @endif

                            @if (session('error'))
                                <div class="alert alert-danger" role="alert">
                                    {{ session('error') }}
                                </div>
                            @endif

                            @if ($errors->any())
                                <div class="alert alert-danger" role="alert">
                                    <ul class="mb-0">
                                        @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form action="{{ route('register') }}" class="ltn__form-box contact-form-box" method="POST" id="register-form">
                                @csrf
                                <input type="text" name="name" value="{{ old('name') }}" placeholder="Ho va ten*" required>

                                <input type="email" name="email" value="{{ old('email') }}" placeholder="email@gmail.com*" required>

                                <div class="password-field-wrapper">
                                    <input type="password" name="password" id="register-password" placeholder="Mat khau*" required>
                                    <button type="button" class="password-toggle" data-password-target="register-password" aria-label="Hien mat khau" title="Hien mat khau">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <div class="password-field-wrapper">
                                    <input type="password" name="confirmpassword" id="register-password-confirmation" placeholder="Xac nhan mat khau*" required>
                                    <button type="button" class="password-toggle" data-password-target="register-password-confirmation" aria-label="Hien mat khau" title="Hien mat khau">
                                        <i class="fas fa-eye" aria-hidden="true"></i>
                                    </button>
                                </div>

                                <label class="checkbox-inline">
                                    <input type="checkbox" name="checkbox1" value="1" required>
                                    Toi dong y cho karate_do.shop su dung thong tin ca nhan de tu van san pham,
                                    xac nhan va xu ly don hang theo chinh sach bao mat.
                                </label>

                                <label class="checkbox-inline">
                                    <input type="checkbox" name="checkbox2" value="1" required>
                                    Khi nhan “Tao tai khoan”, toi dong y voi chinh sach bao mat cua shop.
                                </label>

                                <div class="btn-wrapper">
                                    <button class="theme-btn-1 btn reverse-color btn-block" type="submit">TAO
                                        TAI KHOAN</button>
                                </div>
                            </form>
                            <div class="by-agree text-center">
                                <p>Bang viec tao tai khoan, ban dong y voi:</p>
                                <p><a href="#">DIEU KHOAN SU DUNG &nbsp; &nbsp; | &nbsp; &nbsp; CHINH SACH BAO MAT</a></p>
                                <div class="go-to-btn mt-50">
                                    <a href="{{ route('login') }}">BAN DA CO TAI KHOAN?</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- LOGIN AREA END -->

        <style>
            .password-field-wrapper {
                position: relative;
            }

            .password-field-wrapper input {
                padding-right: 48px;
            }

            .password-toggle {
                position: absolute;
                top: 50%;
                right: 12px;
                width: 32px;
                height: 32px;
                padding: 0;
                border: 0;
                background: transparent;
                color: #777;
                cursor: pointer;
                transform: translateY(-50%);
            }

            .password-toggle:hover,
            .password-toggle:focus {
                color: #c62828;
                outline: none;
            }
        </style>

        <script>
            document.querySelectorAll('.password-toggle').forEach(function (toggle) {
                toggle.addEventListener('click', function () {
                    var passwordInput = document.getElementById(toggle.dataset.passwordTarget);
                    var icon = toggle.querySelector('i');
                    var isHidden = passwordInput.type === 'password';

                    passwordInput.type = isHidden ? 'text' : 'password';
                    icon.classList.toggle('fa-eye', !isHidden);
                    icon.classList.toggle('fa-eye-slash', isHidden);
                    toggle.setAttribute('aria-label', isHidden ? 'An mat khau' : 'Hien mat khau');
                    toggle.setAttribute('title', isHidden ? 'An mat khau' : 'Hien mat khau');
                });
            });
        </script>
   
@endsection