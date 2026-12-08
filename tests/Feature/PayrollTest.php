<?php

namespace Tests\Feature;

use App\Models\NguoiDung;
use App\Models\CaLamViec;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PayrollTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Support\Facades\URL::defaults(['admin_session' => str_repeat('a', 32)]);
        Schema::create('roles', function (Blueprint $table) {
            $table->id(); $table->string('name');
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('email');
            $table->string('status'); $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('default_shift_id')->nullable(); $table->timestamps();
        });
        (require database_path('migrations/tao_bang_ca_lam_va_cham_cong.php'))->up();
        (require database_path('migrations/them_anh_xac_nhan_cham_cong.php'))->up();
        (require database_path('migrations/tao_bang_thong_bao.php'))->up();
        (require database_path('migrations/them_don_gia_ca_theo_thang.php'))->up();
        (require database_path('migrations/them_don_gia_gio_cho_ca.php'))->up();
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('handled_by')->nullable();
            $table->unsignedBigInteger('shift_id')->nullable();
            $table->string('shift_name')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->string('status')->default('pending');
        });
        DB::table('roles')->insert([['id' => 1, 'name' => 'admin'], ['id' => 2, 'name' => 'staff']]);
        NguoiDung::create(['name' => 'Admin', 'email' => 'admin@example.test', 'status' => 'active', 'role_id' => 1]);
        NguoiDung::create(['name' => 'Staff', 'email' => 'staff@example.test', 'status' => 'active', 'role_id' => 2]);
    }

    public function test_admin_can_view_and_save_rates_independently_for_each_month()
    {
        $this->actingAs(NguoiDung::find(1), 'admin');
        $this->get(route('admin.shifts.payroll', ['month' => '2026-09']))->assertOk()->assertSee('Staff');
        foreach (['2026-09' => 100000, '2026-10' => 120000] as $month => $amount) {
            $this->put(route('admin.shifts.payroll.rates'), ['month' => $month, 'staff_id' => 2, 'rates' => [1 => $amount]])
                ->assertSessionHasNoErrors()->assertRedirect();
            $this->assertDatabaseHas('staff_shift_rates', ['user_id' => 2, 'shift_id' => 1, 'month' => $month.'-01', 'hourly_amount' => $amount]);
        }
        $this->assertDatabaseCount('staff_shift_rates', 2);
        $this->get(route('admin.shifts.payroll', ['month' => 'invalid']))->assertSessionHasErrors('month');
        $this->put(route('admin.shifts.payroll.rates'), ['month' => '2026-09', 'staff_id' => 2, 'rates' => [1 => -1]])->assertSessionHasErrors('rates.1');
    }

    public function test_staff_can_only_view_their_own_payroll_and_cannot_change_rates()
    {
        $staff = NguoiDung::find(2);
        $otherStaff = NguoiDung::create([
            'name' => 'Other staff',
            'email' => 'other-staff@example.test',
            'status' => 'active',
            'role_id' => 2,
        ]);
        \App\Models\NhatKyLamViec::create([
            'user_id' => $staff->id,
            'shift_id' => 1,
            'shift_name' => 'Ca Sáng',
            'login_at' => '2026-09-01 08:00:00',
            'check_in_at' => '2026-09-01 08:00:00',
            'check_out_at' => '2026-09-01 12:00:00',
            'status' => 'completed',
        ]);
        \App\Models\NhatKyLamViec::create([
            'user_id' => $otherStaff->id,
            'shift_id' => 1,
            'shift_name' => 'Ca Sáng',
            'login_at' => '2026-09-01 08:00:00',
            'check_in_at' => '2026-09-01 08:00:00',
            'check_out_at' => '2026-09-01 12:00:00',
            'status' => 'completed',
        ]);

        $this->actingAs($staff, 'admin');
        $this->get(route('admin.shifts.payroll', ['month' => '2026-09', 'staff_id' => $otherStaff->id]))
            ->assertOk()
            ->assertSee('Lương của tôi')
            ->assertSee('80.000')
            ->assertDontSee('Other staff')
            ->assertDontSee('rates[');
        $this->put(route('admin.shifts.payroll.rates'), ['month' => '2026-09', 'staff_id' => 2, 'rates' => [1 => 100000]])
            ->assertRedirect(route('admin.orders.index'));
        $this->assertDatabaseCount('staff_shift_rates', 0);
    }

    public function test_staff_cannot_view_the_dashboard()
    {
        $this->actingAs(NguoiDung::find(2), 'admin');

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.orders.index'));
    }

    public function test_hourly_rate_defaults_can_be_edited_and_reset()
    {
        $this->actingAs(NguoiDung::find(1), 'admin');
        $url = route('admin.shifts.payroll', ['month' => '2026-09']);
        $this->get($url)->assertViewHas('rows', fn ($rows) => $rows->first()['report']['shifts'][1]['rate'] === 20000);
        $this->put(route('admin.shifts.payroll.rates'), ['month' => '2026-09', 'staff_id' => 2, 'rates' => [1 => 25000]])->assertSessionHasNoErrors();
        $this->get($url)->assertViewHas('rows', fn ($rows) => $rows->first()['report']['shifts'][1]['rate'] == 25000);
        $this->put(route('admin.shifts.payroll.rates'), ['month' => '2026-09', 'staff_id' => 2, 'rates' => [1 => '']])->assertSessionHasNoErrors();
        $this->get($url)->assertViewHas('rows', fn ($rows) => $rows->first()['report']['shifts'][1]['rate'] === 20000);
        DB::table('staff_shift_rates')->insert(['user_id' => 2, 'shift_id' => 1, 'month' => '2026-09-01', 'amount' => 100000]);
        $this->get($url)->assertViewHas('rows', fn ($rows) => $rows->first()['report']['shifts'][1]['rate'] == 25000);
    }

    public function test_shift_detection_uses_configured_times_and_active_flag()
    {
        try {
            Carbon::setTestNow('2026-09-01 07:30:00');
            $this->assertNull(CaLamViec::getCurrentShift());
            Carbon::setTestNow('2026-09-01 08:00:00');
            $this->assertSame(1, CaLamViec::getCurrentShift()->id);
            Carbon::setTestNow('2026-09-01 12:00:00');
            $this->assertNull(CaLamViec::getCurrentShift());
            Carbon::setTestNow('2026-09-01 13:00:00');
            $this->assertSame(2, CaLamViec::getCurrentShift()->id);
            CaLamViec::where('id', 2)->update(['is_active' => false]);
            $this->assertNull(CaLamViec::getCurrentShift());
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_check_in_and_check_out_feed_the_monthly_report()
    {
        $staff = NguoiDung::find(2);
        $staff->update(['default_shift_id' => 1]);
        $this->actingAs($staff, 'admin');
        try {
            Carbon::setTestNow('2026-09-02 09:00:00');
            Storage::fake('local');
            $this->post(route('admin.shifts.checkin'), [
                'shift_id' => 1,
                'face_photo' => UploadedFile::fake()->createWithContent(
                    'check-in.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/r3sAAAAASUVORK5CYII=')
                ),
                'face_photo_consent' => '1',
                'note' => 'Đã nhận bàn giao đầu ca.',
            ])->assertSessionHas('success');
            $workLog = \App\Models\NhatKyLamViec::firstOrFail();
            Storage::disk('public')->assertExists($workLog->check_in_photo_path);
            $this->assertSame('Đã nhận bàn giao đầu ca.', $workLog->note);
            $this->assertNotNull($workLog->face_photo_consent_at);
            $this->get(route('admin.shifts.checkin-photo', $workLog))->assertOk();
            $otherStaff = NguoiDung::create([
                'name' => 'Other staff',
                'email' => 'other-staff@example.test',
                'status' => 'active',
                'role_id' => 2,
            ]);
            $this->actingAs($otherStaff, 'admin')
                ->get(route('admin.shifts.checkin-photo', $workLog))
                ->assertForbidden();
            $otherStaff->delete();
            $this->actingAs($staff, 'admin');
            $this->assertDatabaseHas('notifications', [
                'user_id' => 2,
                'type' => 'late_check_in',
                'message' => 'Bạn check-in ca [Ca Sáng (08:00 - 12:00)] muộn 1 giờ 0 phút.',
            ]);
            $this->post(route('admin.shifts.checkin'), ['shift_id' => 1])->assertSessionHas('error');
            $this->assertDatabaseCount('staff_work_logs', 1);
            Carbon::setTestNow('2026-09-02 12:00:00');
            $this->post(route('admin.shifts.checkout'))->assertSessionHas('success');
            $this->assertDatabaseHas('staff_work_logs', ['user_id' => 2, 'status' => 'completed', 'total_minutes' => 180]);
            for ($orderId = 1; $orderId <= 11; $orderId++) {
                DB::table('orders')->insert([
                    'id' => $orderId,
                    'handled_by' => 2,
                    'shift_id' => 1,
                    'shift_name' => 'Ca Sáng (08:00 - 12:00)',
                    'confirmed_at' => Carbon::parse('2026-09-02 09:00:00')->addMinutes($orderId)->toDateTimeString(),
                    'status' => 'processing',
                ]);
            }
            DB::table('orders')->insert([
                'id' => 12,
                'handled_by' => 2,
                'shift_id' => 1,
                'shift_name' => 'Ca Sáng (08:00 - 12:00)',
                'confirmed_at' => '2026-09-02 09:30:00',
                'status' => 'cancelled',
            ]);
            $this->actingAs(NguoiDung::find(1), 'admin');
            $this->put(route('admin.shifts.payroll.rates'), ['month' => '2026-09', 'staff_id' => 2, 'rates' => [1 => 100000]]);
            $this->get(route('admin.shifts.payroll', ['month' => '2026-09']))->assertOk()
                ->assertViewHas('rows', fn ($rows) => $rows->first()['report']['salary'] === 400000)
                ->assertViewHas('rows', fn ($rows) => $rows->first()['report']['bonus'] === 100000)
                ->assertViewHas('rows', fn ($rows) => $rows->first()['report']['shifts'][1]['orders'] === 11)
                ->assertSee('400.000');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_check_in_requires_a_photo_and_explicit_consent()
    {
        try {
            Carbon::setTestNow('2026-09-02 09:00:00');
            $staff = NguoiDung::find(2);
            $staff->update(['default_shift_id' => 1]);
            $this->actingAs($staff, 'admin')
                ->post(route('admin.shifts.checkin'), ['shift_id' => 1])
                ->assertSessionHasErrors(['face_photo', 'face_photo_consent']);

            $this->assertDatabaseCount('staff_work_logs', 0);
        } finally {
            Carbon::setTestNow();
        }
    }
}
