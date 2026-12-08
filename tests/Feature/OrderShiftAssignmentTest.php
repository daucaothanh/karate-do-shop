<?php

namespace Tests\Feature;

use App\Models\CaLamViec;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderShiftAssignmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('work_shifts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        DB::table('work_shifts')->insert([
            ['id' => 1, 'name' => 'Ca Sáng', 'start_time' => '08:00:00', 'end_time' => '12:00:00', 'is_active' => true],
            ['id' => 2, 'name' => 'Ca Chiều', 'start_time' => '13:00:00', 'end_time' => '17:30:00', 'is_active' => true],
            ['id' => 3, 'name' => 'Ca Tối', 'start_time' => '18:00:00', 'end_time' => '22:00:00', 'is_active' => true],
        ]);
    }

    public function test_orders_are_assigned_to_the_active_shift_or_the_next_shift_after_hours()
    {
        $this->assertSame(1, CaLamViec::getShiftForOrderAt('2026-10-21 11:00:00')->id);
        $this->assertSame(2, CaLamViec::getShiftForOrderAt('2026-10-21 12:00:00')->id);
        $this->assertSame(2, CaLamViec::getShiftForOrderAt('2026-10-21 12:30:00')->id);
        $this->assertSame(3, CaLamViec::getShiftForOrderAt('2026-10-21 17:45:00')->id);
        $this->assertSame(1, CaLamViec::getShiftForOrderAt('2026-10-21 22:01:00')->id);
        $this->assertSame(1, CaLamViec::getShiftForOrderAt('2026-10-22 07:59:00')->id);
    }
}
