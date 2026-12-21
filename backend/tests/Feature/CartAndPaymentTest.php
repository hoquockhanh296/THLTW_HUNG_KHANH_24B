<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CartAndPaymentTest extends TestCase
{
    private User $customer;
    private ProductVariant $variant;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'payment_transactions',
            'order_items',
            'orders',
            'coupons',
            'cart_items',
            'product_variants',
            'products',
            'brands',
            'categories',
            'personal_access_tokens',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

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

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->softDeletes();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();
            $table->softDeletes();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('brand_id')->nullable();
            $table->string('name', 200);
            $table->string('slug', 220)->unique();
            $table->text('description')->nullable();
            $table->integer('price');
            $table->integer('sale_price')->nullable();
            $table->string('thumbnail')->nullable();
            $table->string('gender', 20)->default('unisex');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->string('size', 10);
            $table->string('color', 30);
            $table->integer('stock')->default(0);
        });

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('variant_id');
            $table->integer('quantity')->default(1);
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('discount_type', 20)->default('percent');
            $table->integer('discount_value');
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
            $table->string('payment_method', 30)->default('cod');
            $table->string('payment_status', 30)->default('unpaid');
            $table->timestamp('paid_at')->nullable();
            $table->string('status', 30)->default('pending');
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
            $table->integer('amount');
            $table->string('currency', 10)->default('VND');
            $table->string('status', 30)->default('pending');
            $table->text('payment_url')->nullable();
            $table->text('qr_url')->nullable();
            $table->json('raw_request')->nullable();
            $table->json('raw_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        $this->customer = User::create([
            'full_name' => 'Nguyễn Văn An',
            'email' => 'an@gmail.com',
            'password' => 'password',
            'phone' => '0912345678',
            'address' => '123 Lê Lợi, Q1, TP.HCM',
            'role' => 'customer',
        ]);

        $category = Category::create([
            'name' => 'Áo thun',
            'slug' => 'ao-thun',
        ]);

        $brand = Brand::create([
            'name' => 'Urban Basic',
            'slug' => 'urban-basic',
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'name' => 'Áo thun cotton basic',
            'slug' => 'ao-thun-cotton-basic',
            'price' => 250000,
            'sale_price' => 200000,
            'is_active' => true,
        ]);

        $this->variant = ProductVariant::create([
            'product_id' => $product->id,
            'size' => 'M',
            'color' => 'Đen',
            'stock' => 10,
        ]);

        Coupon::create([
            'code' => 'WELCOME10',
            'discount_type' => 'percent',
            'discount_value' => 10,
            'min_order' => 100000,
            'usage_limit' => 100,
            'used_count' => 0,
            'is_active' => true,
        ]);
    }

    public function test_user_can_sync_cart_to_database(): void
    {
        Sanctum::actingAs($this->customer);

        $response = $this->postJson('/api/cart/sync', [
            'mode' => 'replace',
            'items' => [
                ['variant_id' => $this->variant->id, 'quantity' => 2],
            ],
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total_items', 2)
            ->assertJsonPath('data.total_amount', 400000);

        $this->assertDatabaseHas('cart_items', [
            'user_id' => $this->customer->id,
            'variant_id' => $this->variant->id,
            'quantity' => 2,
        ]);
    }

    public function test_user_can_checkout_with_cod_and_coupon(): void
    {
        Sanctum::actingAs($this->customer);

        CartItem::create([
            'user_id' => $this->customer->id,
            'variant_id' => $this->variant->id,
            'quantity' => 2,
        ]);

        $response = $this->postJson('/api/orders/checkout', [
            'receiver_name' => 'Nguyễn Văn An',
            'receiver_phone' => '0912345678',
            'shipping_address' => '123 Lê Lợi, Q1, TP.HCM',
            'payment_method' => 'cod',
            'coupon_code' => 'WELCOME10',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.order.subtotal', 400000)
            ->assertJsonPath('data.order.discount', 40000)
            ->assertJsonPath('data.order.shipping_fee', 30000)
            ->assertJsonPath('data.order.total', 390000)
            ->assertJsonPath('data.order.payment_method', 'cod')
            ->assertJsonPath('data.order.payment_status', 'unpaid');

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $this->customer->id,
        ]);
        $this->assertSame(8, $this->variant->fresh()->stock);
    }

    public function test_user_can_checkout_and_pay_with_momo(): void
    {
        Sanctum::actingAs($this->customer);

        CartItem::create([
            'user_id' => $this->customer->id,
            'variant_id' => $this->variant->id,
            'quantity' => 3,
        ]);

        $checkout = $this->postJson('/api/orders/checkout', [
            'receiver_name' => 'Nguyễn Văn An',
            'receiver_phone' => '0912345678',
            'shipping_address' => '123 Lê Lợi, Q1, TP.HCM',
            'payment_method' => 'momo',
        ]);

        $checkout->assertStatus(201)
            ->assertJsonPath('data.order.payment_method', 'momo')
            ->assertJsonPath('data.order.payment_status', 'pending');

        $txCode = $checkout->json('data.payment.transaction_code');

        $ipn = $this->postJson('/api/payments/momo/ipn', [
            'orderId' => $txCode,
            'requestId' => $txCode,
            'resultCode' => 0,
            'transId' => '2999888777',
            'message' => 'Successful.',
        ]);

        $ipn->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.status', 'confirmed');
    }

    public function test_user_can_checkout_and_confirm_ocb_payment(): void
    {
        Sanctum::actingAs($this->customer);

        CartItem::create([
            'user_id' => $this->customer->id,
            'variant_id' => $this->variant->id,
            'quantity' => 1,
        ]);

        $checkout = $this->postJson('/api/orders/checkout', [
            'receiver_name' => 'Nguyễn Văn An',
            'receiver_phone' => '0912345678',
            'shipping_address' => '123 Lê Lợi, Q1, TP.HCM',
            'payment_method' => 'ocb',
        ]);

        $checkout->assertStatus(201)
            ->assertJsonPath('data.order.payment_method', 'ocb')
            ->assertJsonPath('data.payment.bank_info.bank_code', 'OCB');

        $orderId = $checkout->json('data.order.id');

        $confirm = $this->postJson('/api/payments/ocb/confirm', [
            'order_id' => $orderId,
        ]);

        $confirm->assertStatus(200)
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.status', 'confirmed');
    }

    public function test_user_can_checkout_and_capture_paypal_payment(): void
    {
        Sanctum::actingAs($this->customer);

        CartItem::create([
            'user_id' => $this->customer->id,
            'variant_id' => $this->variant->id,
            'quantity' => 2,
        ]);

        $checkout = $this->postJson('/api/orders/checkout', [
            'receiver_name' => 'Nguyễn Văn An',
            'receiver_phone' => '0912345678',
            'shipping_address' => '123 Lê Lợi, Q1, TP.HCM',
            'payment_method' => 'paypal',
        ]);

        $checkout->assertStatus(201)
            ->assertJsonPath('data.order.payment_method', 'paypal');

        $paypalOrderId = $checkout->json('data.payment.paypal_order_id');

        $capture = $this->postJson('/api/payments/paypal/capture', [
            'paypal_order_id' => $paypalOrderId,
        ]);

        $capture->assertStatus(200)
            ->assertJsonPath('data.payment_status', 'paid')
            ->assertJsonPath('data.status', 'confirmed');
    }
}
