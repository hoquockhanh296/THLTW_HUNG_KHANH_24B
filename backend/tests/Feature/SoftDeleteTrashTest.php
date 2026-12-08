<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SoftDeleteTrashTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DB::statement('PRAGMA foreign_keys = ON');

        Schema::dropIfExists('products');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->softDeletes();

            $table->foreign('parent_id')
                ->references('id')
                ->on('categories')
                ->nullOnDelete();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('logo', 255)->nullable();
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
            $table->string('thumbnail', 255)->nullable();
            $table->string('gender', 10)->default('unisex');
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->restrictOnDelete();

            $table->foreign('brand_id')
                ->references('id')
                ->on('brands')
                ->nullOnDelete();
        });
    }

    public function test_category_soft_delete_and_trash(): void
    {
        $createRes = $this->postJson('/api/categories', [
            'name' => 'Áo Khoác',
            'description' => 'Các loại áo khoác',
        ]);
        $createRes->assertStatus(201)->assertJsonPath('data.slug', 'ao-khoac');
        $catId = $createRes->json('data.id');

        // Soft delete
        $this->deleteJson("/api/categories/{$catId}")
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        // Soft deleting again returns 404
        $this->deleteJson("/api/categories/{$catId}")->assertStatus(404);

        // Hidden from active list & detail
        $this->getJson('/api/categories')->assertStatus(200)->assertJsonCount(0, 'data');
        $this->getJson("/api/categories/{$catId}")->assertStatus(404);
        $this->getJson('/api/categories/slug/ao-khoac')->assertStatus(404);

        // Visible in trash with search
        $this->getJson('/api/categories/trash?q=Khoác')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $catId);

        // Record still exists in DB with deleted_at set
        $this->assertSoftDeleted('categories', ['id' => $catId]);

        // Cannot create child category pointing to trashed parent
        $this->postJson('/api/categories', [
            'name' => 'Áo Bomber',
            'parent_id' => $catId,
        ])->assertStatus(422);

        // Cannot collide slug with trashed category
        $this->postJson('/api/categories', [
            'name' => 'Áo Khoác',
        ])->assertStatus(422);
    }

    public function test_brand_soft_delete_and_trash(): void
    {
        $brandId = $this->postJson('/api/brands', [
            'name' => 'Urban Basic',
            'is_active' => false,
        ])->assertStatus(201)->json('data.id');

        $catId = $this->postJson('/api/categories', ['name' => 'Áo Thun'])->json('data.id');

        // Soft delete inactive brand -> hidden from active, visible in trash
        $this->deleteJson("/api/brands/{$brandId}")->assertStatus(200);
        $this->getJson("/api/brands/{$brandId}")->assertStatus(404);
        $this->getJson('/api/brands/trash')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $brandId);

        $this->assertSoftDeleted('brands', ['id' => $brandId]);

        // Cannot assign trashed brand to new product
        $this->postJson('/api/products', [
            'category_id' => $catId,
            'brand_id' => $brandId,
            'name' => 'Áo Thun Mới',
            'price' => 220000,
        ])->assertStatus(422);
    }

    public function test_product_soft_delete_and_trash(): void
    {
        $catId = $this->postJson('/api/categories', ['name' => 'Sơ Mi'])->json('data.id');
        $brandId = $this->postJson('/api/brands', ['name' => 'Classic Man'])->json('data.id');

        $prodId = $this->postJson('/api/products', [
            'category_id' => $catId,
            'brand_id' => $brandId,
            'name' => 'Sơ Mi Trắng',
            'price' => 350000,
            'is_active' => false,
        ])->assertStatus(201)->json('data.id');

        // Soft delete
        $this->deleteJson("/api/products/{$prodId}")->assertStatus(200);
        $this->getJson("/api/products/{$prodId}")->assertStatus(404);
        $this->getJson('/api/products/slug/so-mi-trang')->assertStatus(404);

        // Visible in trash even though is_active = false
        $this->getJson('/api/products/trash?q=Trắng')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $prodId);

        $this->assertSoftDeleted('products', ['id' => $prodId]);
    }
}
