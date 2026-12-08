<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('return_reason')->nullable();
            $table->string('return_damage_photo')->nullable();
            $table->string('refund_qr_image')->nullable();
            $table->timestamp('return_requested_at')->nullable();
            $table->timestamp('customer_received_at')->nullable();
        });
    }

    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'return_reason',
                'return_damage_photo',
                'refund_qr_image',
                'return_requested_at',
                'customer_received_at',
            ]);
        });
    }
};
