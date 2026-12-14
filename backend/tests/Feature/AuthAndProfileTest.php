<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthAndProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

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
    }

    public function test_user_can_register_and_receive_token(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'full_name' => 'Nguyễn Văn A',
            'email' => 'nguyenvana@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'phone' => '0901234567',
            'address' => '123 Đường Lê Lợi, TP.HCM',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.full_name', 'Nguyễn Văn A')
            ->assertJsonPath('data.user.email', 'nguyenvana@example.com')
            ->assertJsonPath('data.user.role', 'customer')
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'user' => ['id', 'full_name', 'email', 'phone', 'address', 'role', 'is_active', 'created_at'],
                    'token',
                    'token_type',
                ],
            ]);

        $this->assertDatabaseHas('users', [
            'email' => 'nguyenvana@example.com',
            'full_name' => 'Nguyễn Văn A',
            'role' => 'customer',
        ]);
    }

    public function test_register_returns_already_exists_message_for_duplicate_email(): void
    {
        User::create([
            'full_name' => 'Existing User',
            'email' => 'used@example.com',
            'password' => 'secret123',
        ]);

        $response = $this->postJson('/api/auth/register', [
            'full_name' => 'Another User',
            'email' => 'used@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', false)
            ->assertJsonPath('already_exists', true)
            ->assertJsonPath('message', 'Email này đã có rồi.');
    }

    public function test_register_validates_password_confirmation(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'full_name' => 'Another User',
            'email' => 'newuser@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'mismatch',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    }

    public function test_profile_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/profile')->assertStatus(401);
    }

    public function test_authenticated_user_can_view_profile(): void
    {
        $registerRes = $this->postJson('/api/auth/register', [
            'full_name' => 'Trần Thị B',
            'email' => 'tranthib@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $token = $registerRes->json('data.token');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/profile')
            ->assertStatus(200)
            ->assertJsonPath('data.full_name', 'Trần Thị B')
            ->assertJsonPath('data.email', 'tranthib@example.com');
    }
}
