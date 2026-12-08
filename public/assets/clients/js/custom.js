$(document).ready(function () {
    const csrfToken = $('meta[name="csrf-token"]').attr('content');

    $(document).on('submit', 'form[action*="/cart"], form[action*="/wishlist"]', function (event) {
        const form = $(this);
        const action = form.attr('action');

        if (!action || !/\/cart|\/wishlist/.test(action)) {
            return;
        }

        event.preventDefault();

        const fetchOptions = {
            method: 'POST',
            body: new FormData(this),
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': csrfToken || '',
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        };

        fetch(action, fetchOptions)
            .then(async response => {
                let payload = {};

                if ((response.headers.get('content-type') || '').includes('application/json')) {
                    payload = await response.json();
                } else if (response.redirected) {
                    window.location.assign(response.url);
                    return;
                } else {
                    throw new Error('Máy chủ trả về dữ liệu không hợp lệ.');
                }

                if (!response.ok) {
                    if (payload.redirect) {
                        window.location.assign(payload.redirect);
                        return;
                    }
                    throw new Error(payload.message || 'Có lỗi xảy ra.');
                }

                if (payload.message && typeof toastr !== 'undefined') {
                    toastr.success(payload.message, 'Thành công', {
                        closeButton: true,
                        progressBar: true,
                        timeOut: 2500
                    });
                }

                const cartItems = Array.isArray(payload.cart_items) ? payload.cart_items : [];
                const derivedCartCount = cartItems.reduce((sum, item) => sum + Number(item.quantity || 0), 0);

                if (typeof payload.cart_count !== 'undefined') {
                    const cartCount = Array.isArray(payload.cart_items) ? derivedCartCount : Number(payload.cart_count || 0);
                    $('#headerCartCountBadge, #headerCartCountBadgeHome, #mobileCartCountBadge').text(cartCount);
                    $('.ltn__utilize-menu-title').filter(function () {
                        return $(this).text().indexOf('Giỏ hàng của bạn') !== -1;
                    }).text('Giỏ hàng của bạn (' + cartCount + ')');
                }

                if (typeof payload.wishlist_count !== 'undefined') {
                    const wishlistCount = Number(payload.wishlist_count);
                    $('#headerWishlistCountBadge, #mobileWishlistCountBadge').text(wishlistCount);
                }

                if (Array.isArray(payload.cart_items)) {
                    updateMiniCart(cartItems, payload.cart_subtotal || 0, payload);
                } else if (typeof payload.cart_count !== 'undefined') {
                    updateMiniCart([], payload.cart_subtotal || 0, payload);
                }

                if (payload.refresh) {
                    const refreshDelay = Number(payload.refresh_delay);
                    if (Number.isFinite(refreshDelay) && refreshDelay > 0) {
                        window.setTimeout(() => window.location.reload(), refreshDelay);
                    } else {
                        window.location.reload();
                    }
                    return;
                }

                if (payload.redirect) {
                    window.location.href = payload.redirect;
                }
            })
            .catch(error => {
                if (typeof toastr !== 'undefined') {
                    toastr.error(error.message || 'Có lỗi xảy ra.', 'Lỗi', {
                        closeButton: true,
                        progressBar: true,
                        timeOut: 3000
                    });
                }
            });
    });

    function updateMiniCart(items, subtotal, urls) {
        const menu = $('.ltn__utilize-menu-inner');
        const cartWrap = menu.find('.ltn__utilize-menu-cart-wrap');
        const footer = '<div id="miniCartSummary" class="d-flex justify-content-between font-weight-bold mb-3" style="font-size: 15px;">'
            + '<span>Tổng tạm tính:</span>'
            + '<span id="miniCartSubtotal" class="text-danger"></span>'
            + '</div>'
            + '<div id="miniCartActions" class="btn-wrapper">'
            + '<a href="' + escapeHtml(urls.cart_url) + '" class="theme-btn-1 btn btn-effect-1 d-block text-center mb-2">Xem giỏ hàng</a>'
            + '<a href="' + escapeHtml(urls.checkout_url) + '" class="theme-btn-2 btn btn-effect-2 d-block text-center">Tiến hành thanh toán</a>'
            + '</div>';
        const emptyState = '<div class="text-center py-4 text-muted">'
            + '<i class="fa fa-shopping-cart fa-3x mb-2 d-block text-muted"></i>'
            + '<p class="mb-3">Giỏ hàng của bạn đang trống.</p>'
            + '<a href="' + escapeHtml(urls.products_url) + '" class="theme-btn-1 btn btn-effect-1 btn-sm">Mua sắm ngay</a>'
            + '</div>';

        menu.find('.text-center.py-4.text-muted').remove();

        if (!Array.isArray(items) || items.length === 0) {
            if (cartWrap.length) {
                cartWrap.remove();
            }
            menu.find('#miniCartSummary, #miniCartActions').remove();
            menu.append(emptyState);
            return;
        }

        if (!cartWrap.length) {
            menu.find('.ltn__utilize-menu-head').after('<div class="ltn__utilize-menu-cart-wrap" style="max-height: 380px; overflow-y: auto; margin-bottom: 20px;"></div>');
        }

        const html = items.map(function (item) {
            const options = [item.color ? '<span class="text-danger">Màu: ' + escapeHtml(item.color) + '</span>' : '', item.size ? '<span>Size: ' + escapeHtml(item.size) + '</span>' : ''].filter(Boolean).join(' | ');
            const lineTotal = Number(item.quantity * item.price).toLocaleString('vi-VN');

            return '<div class="d-flex align-items-center py-2 border-bottom">'
                + '<img src="' + escapeHtml(item.image) + '" alt="' + escapeHtml(item.name) + '" style="width: 50px; height: 50px; object-fit: contain; border-radius: 6px; border: 1px solid #e2e8f0; margin-right: 12px;">'
                + '<div class="flex-grow-1" style="line-height: 1.3;">'
                + '<a href="' + escapeHtml(item.url) + '" class="font-weight-bold text-dark d-block text-truncate" style="max-width: 170px; font-size: 13px;">' + escapeHtml(item.name) + '</a>'
                + '<div style="font-size: 11px; color: #64748b;">' + options + '</div>'
                + '<div class="font-weight-bold text-danger" style="font-size: 12.5px;">' + item.quantity + ' × ' + lineTotal + ' ₫</div>'
                + '</div></div>';
        }).join('');

        menu.find('.ltn__utilize-menu-cart-wrap').html(html);
        menu.find('#miniCartSummary, #miniCartActions').remove();
        menu.append(footer);
        menu.find('#miniCartSubtotal').text(Number(subtotal).toLocaleString('vi-VN') + ' ₫');
    }

    function escapeHtml(value) {
        return $('<div>').text(value || '').html();
    }

    //đăng ký
    $('#register-form').on('submit', function (event) {
        const form = $(this);
        const name = $.trim(form.find('input[name="name"]').val());
        const email = $.trim(form.find('input[name="email"]').val());
        const password = form.find('input[name="password"]').val();
        const confirmPassword = form.find('input[name="confirmpassword"]').val();
        const checkbox1 = form.find('input[name="checkbox1"]').is(':checked');
        const checkbox2 = form.find('input[name="checkbox2"]').is(':checked');
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        const errors = [];

        if (name.length < 3) {
            errors.push('Họ và tên phải có ít nhất 3 ký tự.');
        }

        if (!emailRegex.test(email)) {
            errors.push('Email không hợp lệ.');
        }

        if (password.length < 6) {
            errors.push('Mật khẩu phải có ít nhất 6 ký tự.');
        }

        if (password !== confirmPassword) {
            errors.push('Mật khẩu nhập lại không khớp.');
        }

        if (!checkbox1 || !checkbox2) {
            errors.push('Bạn cần đồng ý với cả hai chính sách của shop.');
        }

        if (errors.length === 0) {
            return true;
        }

        event.preventDefault();
        const errorMessage = errors.join('<br>');

        if (typeof toastr !== 'undefined') {
            toastr.error(errorMessage, 'Vui lòng kiểm tra lại thông tin', {
                closeButton: true,
                progressBar: true,
                escapeHtml: false,
                timeOut: 5000
            });
        } else {
            alert(errors.join('\n'));
        }
    });
    //login
    $('#login-form').on('submit', function (event) {
        const form = $(this);
        const email = $.trim(form.find('input[name="email"]').val());
        const password = form.find('input[name="password"]').val();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        const errors = [];

        if (!emailRegex.test(email)) {
            errors.push('Email không hợp lệ.');
        }

        if (password.length < 6) {
            errors.push('Mật khẩu phải có ít nhất 6 ký tự.');
        }

        if (errors.length === 0) {
            return true;
        }

        event.preventDefault();
        const errorMessage = errors.join('<br>');

        if (typeof toastr !== 'undefined') {
            toastr.error(errorMessage, 'Vui lòng kiểm tra lại thông tin', {
                closeButton: true,
                progressBar: true,
                escapeHtml: false,
                timeOut: 5000
            });
        } else {
            alert(errors.join('\n'));
        }
    });
    
    // Validate reset password form
    $("#reset-password-form").on("submit", function (e) {
        const form = $(this);
        const email = $.trim(form.find('input[name="email"]').val());
        const password = form.find('input[name="password"]').val();
        const confirmPassword = form.find('input[name="password_confirmation"]').val();
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        const errors = [];

        if (!emailRegex.test(email)) {
            errors.push("Email không hợp lệ.");
        }

        if (password.length < 6) {
            errors.push("Mật khẩu phải có ít nhất 6 ký tự.");
        }

        if (password !== confirmPassword) {
            errors.push("Mật khẩu nhập lại không khớp.");
        }

        if (errors.length > 0) {
            e.preventDefault();
            const errorMessage = errors.join('<br>');
            if (typeof toastr !== 'undefined') {
                toastr.error(errorMessage, 'Lỗi', {
                    closeButton: true,
                    progressBar: true,
                    escapeHtml: false,
                    timeOut: 5000
                });
            } else {
                alert(errors.join('\n'));
            }
        }
    });
});