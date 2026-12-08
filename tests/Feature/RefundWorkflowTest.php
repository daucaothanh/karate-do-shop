<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\TongQuanController;
use App\Models\DiaChiGiaoHang;
use App\Models\DonHang;
use App\Models\NguoiDung;
use App\Models\ThanhToan;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RefundWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_complete_refunds_and_customer_gets_the_receipt()
    {
        Storage::fake('public');
        $admin = $this->createUser('admin', 'admin@example.test');
        $staff = $this->createUser('staff', 'staff@example.test');
        $customer = $this->createUser('customer', 'customer@example.test');
        $order = $this->createReturnOrder($customer);

        ThanhToan::create([
            'order_id' => $order->id,
            'payment_method' => 'cash',
            'amount' => 50000,
            'status' => 'completed',
        ]);

        $session = str_repeat('a', 32);
        $refundUrl = route('admin.orders.return.refund', [
            'admin_session' => $session,
            'order' => $order->id,
        ]);
        $upload = fn () => UploadedFile::fake()->createWithContent(
            'refund.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/rXcAAAAASUVORK5CYII=')
        );

        $this->actingAs($staff, 'admin')
            ->post($refundUrl, ['refund_proof' => $upload()])
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->post($refundUrl, ['refund_proof' => $upload()])
            ->assertSessionHasErrors(['return_received']);

        $this->assertSame('completed', $order->fresh()->status);

        $this->actingAs($admin, 'admin')
            ->post($refundUrl, ['refund_proof' => $upload(), 'return_received' => '1'])
            ->assertRedirect();

        $order->refresh();
        $this->assertSame('refunded', $order->status);
        $this->assertSame(50000.0, (float) $order->refund_amount);
        $this->assertNotNull($order->refunded_at);
        $this->assertSame('completed', $order->payment()->firstOrFail()->status);
        Storage::disk('public')->assertExists($order->refund_proof_image);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $customer->id,
            'type' => 'refund_completed',
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', ['admin_session' => $session, 'status' => 'refunded']))
            ->assertOk()
            ->assertSee('Đã hoàn tiền')
            ->assertSee('Shop đã nhận hàng hoàn');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', ['admin_session' => $session, 'order' => $order->id]))
            ->assertOk()
            ->assertSee('Shop đã nhận hàng hoàn');

        DonHang::create([
            'user_id' => $customer->id,
            'shipping_address_id' => $order->shipping_address_id,
            'total_price' => 90000,
            'status' => 'completed',
        ]);

        $dashboard = app(TongQuanController::class)->index();
        $this->assertSame(90000.0, (float) $dashboard->getData()['totalRevenue']);

        $order->load(['orderItems.product', 'shippingAddress', 'payment', 'user']);
        $customerOrderHtml = view('clients.pages.chi_tiet_don_hang', compact('order'))->render();
        $this->assertStringContainsString('Đơn hàng đã hoàn tiền', $customerOrderHtml);
        $this->assertStringContainsString('Shop đã nhận hàng hoàn', $customerOrderHtml);
        $this->assertStringContainsString('Biên lai hoàn tiền đơn #' . $order->id, $customerOrderHtml);
        $this->assertStringContainsString($order->refund_proof_image, $customerOrderHtml);
    }

    public function test_staff_can_report_return_request_to_admin_but_cannot_refund_it()
    {
        $admin = $this->createUser('admin', 'admin@example.test');
        $staff = $this->createUser('staff', 'staff@example.test');
        $customer = $this->createUser('customer', 'customer@example.test');
        $order = $this->createReturnOrder($customer);
        $staffSession = str_repeat('b', 32);
        $adminSession = str_repeat('c', 32);

        $this->actingAs($staff, 'admin')
            ->get(route('admin.orders.show', [
                'admin_session' => $staffSession,
                'order' => $order->id,
            ]))
            ->assertOk()
            ->assertSee('Báo quản trị viên xử lý')
            ->assertDontSee('Xác nhận đã chuyển');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', [
                'admin_session' => $adminSession,
                'order' => $order->id,
            ]))
            ->assertOk()
            ->assertSee('Hoàn tiền cho khách (chỉ Admin)');

        $this->actingAs($staff, 'admin')
            ->post(route('admin.orders.return.report', [
                'admin_session' => $staffSession,
                'order' => $order->id,
            ]))
            ->assertRedirect();

        $this->assertNotNull($order->fresh()->return_reported_at);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $admin->id,
            'type' => 'return_request',
        ]);
    }

    private function createUser(string $roleName, string $email): NguoiDung
    {
        $role = VaiTro::create(['name' => $roleName]);

        return NguoiDung::create([
            'name' => ucfirst($roleName),
            'email' => $email,
            'password' => bcrypt('password'),
            'status' => 'active',
            'role_id' => $role->id,
        ]);
    }

    private function createReturnOrder(NguoiDung $customer): DonHang
    {
        $address = DiaChiGiaoHang::create([
            'user_id' => $customer->id,
            'fullname' => $customer->name,
            'phone' => '0900000000',
            'address' => 'Test address',
            'city' => 'Ho Chi Minh',
        ]);

        return DonHang::create([
            'user_id' => $customer->id,
            'shipping_address_id' => $address->id,
            'total_price' => 50000,
            'status' => 'completed',
            'return_reason' => 'Wrong size',
            'return_damage_photo' => 'order-returns/damage.png',
            'refund_qr_image' => 'order-returns/customer-qr.png',
            'return_requested_at' => now(),
        ]);
    }
}
