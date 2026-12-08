<?php

namespace Tests\Feature;

use App\Models\CaLamViec;
use App\Models\DiaChiGiaoHang;
use App\Models\DonHang;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class BaoCaoControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (require database_path('migrations/tao_bang_ca_lam_va_cham_cong.php'))->up();
        URL::defaults(['admin_session' => str_repeat('a', 32)]);
    }

    public function test_staff_report_includes_their_confirmed_orders_without_work_log_entries()
    {
        $staffRole = VaiTro::create(['name' => 'staff']);
        $customerRole = VaiTro::create(['name' => 'customer']);
        $morningShift = CaLamViec::create([
            'name' => 'Ca Sáng',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'is_active' => true,
        ]);
        $eveningShift = CaLamViec::create([
            'name' => 'Ca Tối',
            'start_time' => '18:00:00',
            'end_time' => '22:00:00',
            'is_active' => true,
        ]);
        $staff = NguoiDung::create([
            'name' => 'Nhân viên ca sáng',
            'email' => 'morning-staff@example.test',
            'password' => bcrypt('password'),
            'status' => 'active',
            'role_id' => $staffRole->id,
            'default_shift_id' => $morningShift->id,
        ]);
        $otherStaff = NguoiDung::create([
            'name' => 'Nhân viên ca tối',
            'email' => 'evening-staff@example.test',
            'password' => bcrypt('password'),
            'status' => 'active',
            'role_id' => $staffRole->id,
            'default_shift_id' => $eveningShift->id,
        ]);
        $customer = NguoiDung::create([
            'name' => 'Khách hàng',
            'email' => 'customer@example.test',
            'password' => bcrypt('password'),
            'status' => 'active',
            'role_id' => $customerRole->id,
        ]);
        $address = DiaChiGiaoHang::create([
            'user_id' => $customer->id,
            'fullname' => $customer->name,
            'phone' => '0900000000',
            'address' => 'Test address',
            'city' => 'Ho Chi Minh',
        ]);

        DonHang::create([
            'user_id' => $customer->id,
            'shipping_address_id' => $address->id,
            'total_price' => 125000,
            'status' => 'processing',
            'handled_by' => $staff->id,
            'shift_id' => $morningShift->id,
            'shift_name' => $morningShift->name,
            'confirmed_at' => '2026-10-10 09:00:00',
        ]);
        DonHang::create([
            'user_id' => $customer->id,
            'shipping_address_id' => $address->id,
            'total_price' => 50000,
            'status' => 'processing',
            'handled_by' => $otherStaff->id,
            'shift_id' => $eveningShift->id,
            'shift_name' => $eveningShift->name,
            'confirmed_at' => '2026-10-10 19:00:00',
        ]);

        $this->actingAs($staff, 'admin')
            ->get(route('admin.reports.index', [
                'from_date' => '2026-09-01',
                'to_date' => '2026-11-06',
            ]))
            ->assertOk()
            ->assertViewHas('totalOrdersPeriod', 1)
            ->assertViewHas('totalRevenuePeriod', 125000);
    }
}
