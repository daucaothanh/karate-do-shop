<?php

namespace Tests\Feature;

use App\Models\DiaChiGiaoHang;
use App\Models\DonHang;
use App\Models\NguoiDung;
use App\Models\ThanhToan;
use App\Models\VaiTro;
use Illuminate\Support\Facades\Auth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class PaymentTransferTimeDisplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_order_details_show_the_transfer_time_from_the_receipt()
    {
        $role = VaiTro::create(['name' => 'customer']);
        $customer = NguoiDung::create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => bcrypt('password'),
            'status' => 'active',
            'role_id' => $role->id,
        ]);
        $address = DiaChiGiaoHang::create([
            'user_id' => $customer->id,
            'fullname' => $customer->name,
            'phone' => '0900000000',
            'address' => 'Test address',
            'city' => 'Ho Chi Minh',
        ]);
        $order = DonHang::create([
            'user_id' => $customer->id,
            'shipping_address_id' => $address->id,
            'total_price' => 31000,
            'status' => 'pending',
        ]);
        ThanhToan::create([
            'order_id' => $order->id,
            'payment_method' => 'paypal',
            'amount' => 31000,
            'status' => 'completed',
            'paid_at' => '2026-12-05 10:17:00',
            'transfer_at' => '2026-12-05 10:16:00',
        ]);

        $order->load(['orderItems.product', 'shippingAddress', 'payment']);
        $html = view('clients.pages.chi_tiet_don_hang', compact('order'))->render();

        $this->assertStringContainsString('Thời gian chuyển khoản:', $html);
        $this->assertStringContainsString('05/12/2026 10:16', $html);
    }

    public function test_customer_order_details_do_not_substitute_payment_confirmation_time_for_bill_time()
    {
        $role = VaiTro::create(['name' => 'customer']);
        $customer = NguoiDung::create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => bcrypt('password'),
            'status' => 'active',
            'role_id' => $role->id,
        ]);
        $address = DiaChiGiaoHang::create([
            'user_id' => $customer->id,
            'fullname' => $customer->name,
            'phone' => '0900000000',
            'address' => 'Test address',
            'city' => 'Ho Chi Minh',
        ]);
        $order = DonHang::create([
            'user_id' => $customer->id,
            'shipping_address_id' => $address->id,
            'total_price' => 31000,
            'status' => 'pending',
        ]);
        ThanhToan::create([
            'order_id' => $order->id,
            'payment_method' => 'paypal',
            'amount' => 31000,
            'status' => 'completed',
            'paid_at' => '2026-12-05 10:17:00',
        ]);

        $order->load(['orderItems.product', 'shippingAddress', 'payment']);
        $html = view('clients.pages.chi_tiet_don_hang', compact('order'))->render();

        $this->assertStringNotContainsString('10:17', $html);
        $this->assertStringNotContainsString('Thời điểm xác nhận thanh toán:', $html);
    }

    public function test_customer_submitted_transfer_time_is_saved_separately_from_payment_confirmation_time()
    {
        $role = VaiTro::create(['name' => 'customer']);
        $customer = NguoiDung::create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => bcrypt('password'),
            'status' => 'active',
            'role_id' => $role->id,
        ]);
        $address = DiaChiGiaoHang::create([
            'user_id' => $customer->id,
            'fullname' => $customer->name,
            'phone' => '0900000000',
            'address' => 'Test address',
            'city' => 'Ho Chi Minh',
        ]);
        $order = DonHang::create([
            'user_id' => $customer->id,
            'shipping_address_id' => $address->id,
            'total_price' => 31000,
            'status' => 'pending',
        ]);
        ThanhToan::create([
            'order_id' => $order->id,
            'payment_method' => 'paypal',
            'amount' => 31000,
            'status' => 'pending',
        ]);

        $request = Request::create('/orders/' . $order->id . '/confirm-payment', 'POST', [
            'transaction_id' => 'FT123456789',
            'transfer_at' => '2026-12-05T10:16',
        ]);
        $request->setUserResolver(fn () => $customer);

        app(\App\Http\Controllers\Clients\ThanhToanController::class)->confirmPayment($request, $order);

        $payment = $order->payment()->firstOrFail();
        $this->assertSame('FT123456789', $payment->transaction_id);
        $this->assertSame('2026-12-05 10:16:00', $payment->transfer_at->format('Y-m-d H:i:s'));
        $this->assertNull($payment->paid_at);
        $this->assertSame('pending', $payment->status);
    }

    public function test_admin_can_correct_the_receipt_time_after_payment_was_completed()
    {
        $role = VaiTro::create(['name' => 'admin']);
        $admin = NguoiDung::create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'status' => 'active',
            'role_id' => $role->id,
        ]);
        $address = DiaChiGiaoHang::create([
            'user_id' => $admin->id,
            'fullname' => $admin->name,
            'phone' => '0900000000',
            'address' => 'Test address',
            'city' => 'Ho Chi Minh',
        ]);
        $order = DonHang::create([
            'user_id' => $admin->id,
            'shipping_address_id' => $address->id,
            'total_price' => 31000,
            'status' => 'processing',
        ]);
        ThanhToan::create([
            'order_id' => $order->id,
            'payment_method' => 'paypal',
            'amount' => 31000,
            'status' => 'completed',
            'paid_at' => '2026-12-05 10:17:00',
            'transfer_at' => '2026-12-05 10:17:00',
            'payment_proof' => 'payment-proofs/receipt.png',
        ]);

        $guard = \Mockery::mock();
        $guard->shouldReceive('user')->once()->andReturn($admin);
        Auth::shouldReceive('guard')->once()->with('admin')->andReturn($guard);

        $request = Request::create('/admin/orders/' . $order->id . '/payment-proof/approve', 'PATCH', [
            'transfer_at' => '2026-12-05T10:16',
        ]);
        app(\App\Http\Controllers\Admin\DonHangController::class)->approvePaymentProof($request, $order);

        $payment = $order->payment()->firstOrFail();
        $this->assertSame('2026-12-05 10:16:00', $payment->transfer_at->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-05 10:17:00', $payment->paid_at->format('Y-m-d H:i:s'));
        $this->assertSame('completed', $payment->status);
    }
}
