<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (!Schema::hasColumn('orders', 'refund_proof_image')) {
                    $table->string('refund_proof_image')->nullable();
                }
                if (!Schema::hasColumn('orders', 'refund_amount')) {
                    $table->decimal('refund_amount', 10, 2)->nullable();
                }
                if (!Schema::hasColumn('orders', 'refunded_at')) {
                    $table->timestamp('refunded_at')->nullable();
                }
                if (!Schema::hasColumn('orders', 'return_reported_at')) {
                    $table->timestamp('return_reported_at')->nullable();
                }
                if (!Schema::hasColumn('orders', 'return_reported_by')) {
                    $table->foreignId('return_reported_by')->nullable()->constrained('users')->nullOnDelete();
                }
            });
        }

    }

    public function down()
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (Schema::hasColumn('orders', 'return_reported_by')) {
                    $table->dropForeign(['return_reported_by']);
                    $table->dropColumn('return_reported_by');
                }
                foreach (['return_reported_at', 'refunded_at', 'refund_amount', 'refund_proof_image'] as $column) {
                    if (Schema::hasColumn('orders', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
