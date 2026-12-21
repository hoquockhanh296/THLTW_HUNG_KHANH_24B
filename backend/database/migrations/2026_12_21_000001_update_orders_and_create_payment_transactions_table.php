<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders')) {
            $driver = DB::getDriverName();

            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement("ALTER TABLE `orders` MODIFY COLUMN `payment_method` ENUM('cod','bank','momo','vnpay','ocb','paypal') NOT NULL DEFAULT 'cod'");
                DB::statement("ALTER TABLE `orders` MODIFY COLUMN `payment_status` ENUM('unpaid','pending','paid','failed','refunded') NOT NULL DEFAULT 'unpaid'");
            }

            if (! Schema::hasColumn('orders', 'paid_at')) {
                Schema::table('orders', function (Blueprint $table) {
                    $table->timestamp('paid_at')->nullable()->after('payment_status');
                });
            }
        }

        if (! Schema::hasTable('payment_transactions')) {
            Schema::create('payment_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('order_id')->index();
                $table->string('gateway', 30)->index(); // cod, momo, ocb, paypal
                $table->string('transaction_code', 100)->unique();
                $table->string('gateway_transaction_id', 120)->nullable()->index();
                $table->decimal('amount', 12, 0);
                $table->string('currency', 10)->default('VND');
                $table->string('status', 30)->default('pending')->index(); // pending, paid, failed, cancelled, refunded
                $table->text('payment_url')->nullable();
                $table->text('qr_url')->nullable();
                $table->json('raw_request')->nullable();
                $table->json('raw_response')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();

                $table->foreign('order_id')
                    ->references('id')
                    ->on('orders')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'paid_at')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('paid_at');
            });
        }
    }
};
