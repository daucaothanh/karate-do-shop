<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('staff_work_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('staff_work_logs', 'check_in_photo_path')) {
                $table->string('check_in_photo_path')->nullable();
            }

            if (!Schema::hasColumn('staff_work_logs', 'face_photo_consent_at')) {
                $table->dateTime('face_photo_consent_at')->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('staff_work_logs', function (Blueprint $table) {
            if (Schema::hasColumn('staff_work_logs', 'check_in_photo_path')) {
                $table->dropColumn('check_in_photo_path');
            }

            if (Schema::hasColumn('staff_work_logs', 'face_photo_consent_at')) {
                $table->dropColumn('face_photo_consent_at');
            }
        });
    }
};
