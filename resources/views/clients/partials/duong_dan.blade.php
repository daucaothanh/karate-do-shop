        <!-- BREADCRUMB AREA START -->
        <style>
            .breadcrumb-shop {
                padding-top: 80px;
                padding-bottom: 80px;
                background-size: cover;
                background-position: center center;
                background-repeat: no-repeat;
            }

            .breadcrumb-shop .section-subtitle,
            .breadcrumb-shop .section-title,
            .breadcrumb-shop .ltn__breadcrumb-list li,
            .breadcrumb-shop .ltn__breadcrumb-list li a {
                color: #e40f0f !important;
            }
        </style>
        <div class="ltn__breadcrumb-area ltn__breadcrumb-area-2 bg-overlay-theme-black-70 bg-image breadcrumb-shop"
            data-bg="{{ asset('assets/clients/img/banner/anhbanner.png') }}">
            <div class="container">
                <div class="row">
                    <div class="col-lg-12">
                        <div class="ltn__breadcrumb-inner ltn__breadcrumb-inner-2 justify-content-between">
                            <div class="section-title-area ltn__section-title-2">
                                <h6 class="section-subtitle ltn__secondary-color">Chào mừng đến với Shop của chúng tôi</h6>
                                <h1 class="section-title">@yield('breadcrumb')</h1>
                            </div>
                            <div class="ltn__breadcrumb-list">
                                <ul>
                                    <li><a href="{{ url('/') }}">Trang chủ</a></li>
                                    <li>@yield('breadcrumb')</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- BREADCRUMB AREA END -->
