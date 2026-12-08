<?php

namespace Tests\Feature;

use App\Models\CaLamViec;
use App\Models\NhatKyLamViec;
use App\Services\WorkLogAttendanceService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WorkLogAttendanceServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('work_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('staff_work_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('shift_id')->nullable();
            $table->string('shift_name')->nullable();
            $table->dateTime('login_at');
            $table->dateTime('check_in_at')->nullable();
            $table->dateTime('check_out_at')->nullable();
            $table->integer('total_minutes')->default(0);
            $table->integer('orders_handled_count')->default(0);
            $table->decimal('total_revenue_handled', 12, 2)->default(0);
            $table->string('ip_address')->nullable();
            $table->text('note')->nullable();
            $table->string('status')->default('active');
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('type', 50);
            $table->text('message');
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_reports_lateness_in_hours_and_minutes_from_the_shift_start()
    {
        DB::table('work_shifts')->insert([
            'id' => 1,
            'name' => 'Ca Sáng',
            'start_time' => '08:00:00',
            'end_time' => '12:00:00',
            'is_active' => true,
        ]);
        $shift = CaLamViec::findOrFail(1);
        $service = new WorkLogAttendanceService();

        $this->assertSame(92, $service->lateMinutes($shift, Carbon::parse('2026-11-04 09:32:45')));
        $this->assertSame(0, $service->lateMinutes($shift, Carbon::parse('2026-11-04 08:00:00')));
        $this->assertSame('1 giờ 32 phút', $service->formatDuration(92));
    }

    public function test_it_checks_out_expired_shifts_at_exactly_four_hours_and_only_once()
    {
        Carbon::setTestNow('2026-11-04 12:00:00');
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'Staff A'],
            ['id' => 2, 'name' => 'Staff B'],
        ]);
        DB::table('staff_work_logs')->insert([
            [
                'id' => 1,
                'user_id' => 1,
                'shift_name' => 'Ca Sáng',
                'login_at' => '2026-11-04 08:00:00',
                'check_in_at' => '2026-11-04 08:00:00',
                'total_minutes' => 0,
                'orders_handled_count' => 0,
                'total_revenue_handled' => 0,
                'note' => 'Bàn giao từ ca trước',
                'status' => 'active',
                'created_at' => '2026-11-04 08:00:00',
                'updated_at' => '2026-11-04 08:00:00',
            ],
            [
                'id' => 2,
                'user_id' => 2,
                'shift_name' => 'Ca Chiều',
                'login_at' => '2026-11-04 08:01:00',
                'check_in_at' => '2026-11-04 08:01:00',
                'total_minutes' => 0,
                'orders_handled_count' => 0,
                'total_revenue_handled' => 0,
                'note' => null,
                'status' => 'active',
                'created_at' => '2026-11-04 08:01:00',
                'updated_at' => '2026-11-04 08:01:00',
            ],
        ]);

        $service = new WorkLogAttendanceService();

        $this->assertSame(1, $service->closeExpiredShifts());
        $this->assertSame(0, $service->closeExpiredShifts());

        $closedLog = NhatKyLamViec::findOrFail(1);
        $this->assertSame('completed', $closedLog->status);
        $this->assertSame('2026-11-04 12:00:00', $closedLog->check_out_at->format('Y-m-d H:i:s'));
        $this->assertSame(240, (int) $closedLog->total_minutes);
        $this->assertStringContainsString('Tự động kết ca sau 4 giờ', $closedLog->note);
        $this->assertSame('active', NhatKyLamViec::findOrFail(2)->status);
        $this->assertSame(1, DB::table('notifications')->where('type', 'shift_auto_checkout')->count());
    }
}
