<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrderTest extends TestCase
{
    private User $admin;
    private User $customer;
    private User $otherCustomer;
    private Order $pendingOrder;
    private Order $confirmedOrder;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('full_name', 100);
            $table->string('email', 120)->unique();
            $table->string('password');
            $table->string('phone', 20)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('role', 20)->default('customer');
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('discount_type', 20)->default('fixed');
            $table->integer('discount_value')->default(0);
            $table->integer('min_order')->default(0);
            $table->integer('usage_limit')->nullable();
            $table->integer('used_count')->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code', 20)->unique();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('receiver_name', 100);
            $table->string('receiver_phone', 20);
            $table->string('shipping_address', 255);
            $table->string('note', 255)->nullable();
            $table->unsignedBigInteger('coupon_id')->nullable();
            $table->integer('subtotal')->default(0);
            $table->integer('discount')->default(0);
            $table->integer('shipping_fee')->default(0);
            $table->integer('total')->default(0);
            $table->string('payment_method', 20)->default('cod');
            $table->string('payment_status', 20)->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->string('status', 20)->default('pending');
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->string('product_name', 200);
            $table->string('size', 10);
            $table->string('color', 30);
            $table->integer('price');
            $table->integer('quantity')->default(1);
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id');
            $table->string('gateway', 30);
            $table->string('transaction_code', 100)->unique();
            $table->string('gateway_transaction_id', 120)->nullable();
            $table->integer('amount')->default(0);
            $table->string('currency', 10)->default('VND');
            $table->string('status', 30)->default('pending');
            $table->text('payment_url')->nullable();
            $table->text('qr_url')->nullable();
            $table->json('raw_request')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        $this->admin = User::create([
            'full_name' => 'Admin Shop',
            'email' => 'admin@example.com',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $this->customer = User::create([
            'full_name' => 'Khách Hàng A',
            'email' => 'customer@example.com',
            'password' => 'secret123',
            'role' => 'customer',
        ]);

        $this->otherCustomer = User::create([
            'full_name' => 'Khách Hàng B',
            'email' => 'other@example.com',
            'password' => 'secret123',
            'role' => 'customer',
        ]);

        $this->pendingOrder = Order::create([
            'order_code' => 'ORD001',
            'user_id' => $this->customer->id,
            'receiver_name' => 'Khách Hàng A',
            'receiver_phone' => '0901234567',
            'shipping_address' => '123 Lê Lợi, TP.HCM',
            'subtotal' => 500000,
            'shipping_fee' => 30000,
            'total' => 530000,
            'status' => Order::STATUS_PENDING,
        ]);

        OrderItem::create([
            'order_id' => $this->pendingOrder->id,
            'product_name' => 'Áo Thun Basic',
            'size' => 'L',
            'color' => 'Đen',
            'price' => 250000,
            'quantity' => 2,
        ]);

        $this->confirmedOrder = Order::create([
            'order_code' => 'ORD002',
            'user_id' => $this->otherCustomer->id,
            'receiver_name' => 'Khách Hàng B',
            'receiver_phone' => '0912345678',
            'shipping_address' => '456 Nguyễn Huệ, TP.HCM',
            'subtotal' => 300000,
            'total' => 300000,
            'status' => Order::STATUS_CONFIRMED,
        ]);
    }

    public function test_admin_can_list_all_orders_and_customer_sees_only_own_orders(): void
    {
        $adminToken = $this->admin->createToken('admin_token')->plainTextToken;
        $customerToken = $this->customer->createToken('auth_token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->getJson('/api/admin/orders')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer ' . $customerToken)
            ->getJson('/api/orders')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_code', 'ORD001')
            ->assertJsonPath('data.0.status_label', 'Chưa xác nhận');
    }

    public function test_customer_can_view_own_order_detail_but_not_other_users_order(): void
    {
        $customerToken = $this->customer->createToken('auth_token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $customerToken)
            ->getJson("/api/orders/{$this->pendingOrder->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.order_code', 'ORD001')
            ->assertJsonPath('data.user.email', 'customer@example.com')
            ->assertJsonCount(1, 'data.items');

        $this->withHeader('Authorization', 'Bearer ' . $customerToken)
            ->getJson("/api/orders/{$this->confirmedOrder->id}")
            ->assertStatus(404);
    }

    public function test_admin_can_update_order_status_including_paid(): void
    {
        $adminToken = $this->admin->createToken('admin_token')->plainTextToken;
        $customerToken = $this->customer->createToken('auth_token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $customerToken)
            ->patchJson("/api/orders/{$this->pendingOrder->id}/status", ['status' => 'confirmed'])
            ->assertStatus(403);

        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson("/api/orders/{$this->pendingOrder->id}/status", ['status' => 'pending'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.status_label', 'Chưa xác nhận');

        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson("/api/orders/{$this->pendingOrder->id}/status", ['status' => 'confirmed'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.status_label', 'Đã xác nhận');

        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson("/api/orders/{$this->pendingOrder->id}/status", ['status' => 'shipping'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'shipping')
            ->assertJsonPath('data.status_label', 'Đang giao');

        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson("/api/orders/{$this->pendingOrder->id}/status", ['status' => 'paid'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.payment_status_label', 'Đã thanh toán');
    }

    public function test_admin_can_update_payment_status_directly_and_filter_paid_orders(): void
    {
        $adminToken = $this->admin->createToken('admin_token')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->patchJson("/api/admin/orders/{$this->confirmedOrder->id}/status", ['payment_status' => 'paid'])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.payment_status_label', 'Đã thanh toán');

        $this->withHeader('Authorization', 'Bearer ' . $adminToken)
            ->getJson('/api/admin/orders?status=paid')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.order_code', 'ORD002');
    }
}
