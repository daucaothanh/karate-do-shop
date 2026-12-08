<?php

namespace Tests\Feature;

use App\Models\CaLamViec;
use App\Models\DiaChiGiaoHang;
use App\Models\DonHang;
use App\Models\NguoiDung;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class OrderApprovalStatsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (require database_path('migrations/tao_bang_ca_lam_va_cham_cong.php'))->up();
    }

    public function test_admin_can_view_staff_approval_counts_by_day_week_and_month()
    {
        URL::defaults(['admin_session' => str_repeat('a', 32)]);
        Carbon::setTestNow(Carbon::parse('2026-12-05 10:58:00', 'Asia/Ho_Chi_Minh'));

        try {
            $adminRole = VaiTro::create(['name' => 'admin']);
            $staffRole = VaiTro::create(['name' => 'staff']);
            $customerRole = VaiTro::create(['name' => 'customer']);

            $admin = NguoiDung::create([
                'name' => 'Admin',
                'email' => 'admin@example.test',
                'password' => bcrypt('password'),
                'status' => 'active',
                'role_id' => $adminRole->id,
            ]);
            $staffOne = NguoiDung::create([
                'name' => 'Staff One',
                'email' => 'staff-one@example.test',
                'password' => bcrypt('password'),
                'status' => 'active',
                'role_id' => $staffRole->id,
            ]);
            $staffTwo = NguoiDung::create([
                'name' => 'Staff Two',
                'email' => 'staff-two@example.test',
                'password' => bcrypt('password'),
                'status' => 'active',
                'role_id' => $staffRole->id,
            ]);
            $customer = NguoiDung::create([
                'name' => 'Customer',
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
            $shift = CaLamViec::create([
                'name' => 'Ca Sáng',
                'start_time' => '08:00:00',
                'end_time' => '12:00:00',
                'is_active' => true,
            ]);

            foreach ([
                [$staffOne, '2026-12-05 09:00:00'],
                [$staffOne, '2026-12-02 09:00:00'],
                [$staffTwo, '2026-12-03 09:00:00'],
                [$staffTwo, '2026-11-29 09:00:00'],
            ] as [$staff, $confirmedAt]) {
                DonHang::create([
                    'user_id' => $customer->id,
                    'shipping_address_id' => $address->id,
                    'total_price' => 31000,
                    'status' => 'processing',
                    'shift_id' => $shift->id,
                    'shift_name' => $shift->name,
                    'handled_by' => $staff->id,
                    'confirmed_at' => $confirmedAt,
                ]);
            }

            $this->actingAs($admin, 'admin');

            $this->get(route('admin.orders.index', ['approval_period' => 'day']))
                ->assertOk()
                ->assertViewHas('approvedCountInPeriod', 1)
                ->assertViewHas('approvedCountsByStaff', function ($counts) use ($staffOne, $staffTwo) {
                    return (int) $counts->get($staffOne->id, 0) === 1
                        && (int) $counts->get($staffTwo->id, 0) === 0;
                });

            $this->get(route('admin.orders.index', ['approval_period' => 'week']))
                ->assertOk()
                ->assertViewHas('approvedCountInPeriod', 3)
                ->assertViewHas('approvedCountsByStaff', function ($counts) use ($staffOne, $staffTwo) {
                    return (int) $counts->get($staffOne->id, 0) === 2
                        && (int) $counts->get($staffTwo->id, 0) === 1;
                });

            $this->get(route('admin.orders.index', ['approval_period' => 'month']))
                ->assertOk()
                ->assertViewHas('approvedCountInPeriod', 3)
                ->assertViewHas('approvedCountsByStaff', function ($counts) use ($staffOne, $staffTwo) {
                    return (int) $counts->get($staffOne->id, 0) === 2
                        && (int) $counts->get($staffTwo->id, 0) === 1;
                });
        } finally {
            Carbon::setTestNow();
        }
    }
}
