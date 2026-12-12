<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_login_returns_token_and_permissions(): void
    {
        $this->seed(AdminUserSeeder::class);

        $response = $this->postJson('/api/login', [
            'username' => 'admin',
            'password' => 'admin123',
        ]);

        $response->assertOk()
            ->assertJsonStructure([
                'message',
                'token',
                'user' => ['id', 'name', 'username', 'role' => ['id', 'name', 'name_ar'], 'permissions'],
            ]);

        $this->assertNotEmpty($response->json('token'));
        $this->assertContains('products.view', $response->json('user.permissions'));
        $this->assertContains('users.manage', $response->json('user.permissions'));
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_cashier_login_returns_only_its_permissions(): void
    {
        $this->seed(AdminUserSeeder::class);

        $response = $this->postJson('/api/login', [
            'username' => 'cashier',
            'password' => 'cashier123',
        ]);

        $response->assertOk();
        $permissions = $response->json('user.permissions');

        $this->assertEqualsCanonicalizing(
            ['products.view', 'sales.create', 'customers.manage'],
            $permissions
        );
    }

    public function test_login_rejects_wrong_password(): void
    {
        $this->seed(AdminUserSeeder::class);

        $this->postJson('/api/login', ['username' => 'admin', 'password' => 'wrong-password'])
            ->assertUnauthorized();

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_login_requires_username_and_password(): void
    {
        $this->postJson('/api/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['username', 'password']);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = $this->user('cashier', ['is_active' => false]);

        $this->postJson('/api/login', [
            'username' => $user->username,
            'password' => 'password',
        ])->assertForbidden();
    }

    public function test_me_returns_the_authenticated_user(): void
    {
        $user = $this->user('manager');
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('user.username', $user->username)
            ->assertJsonPath('user.role.name', 'manager');
    }

    public function test_logout_revokes_the_current_token(): void
    {
        $user = $this->user('admin');
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);

        // الطلب التالي يجب أن يرفض نفس التوكن بعد حذفه
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/me')
            ->assertUnauthorized();
    }

    public function test_api_requires_authentication(): void
    {
        $this->getJson('/api/products')->assertUnauthorized();
        $this->getJson('/api/sales')->assertUnauthorized();
        $this->getJson('/api/dashboard')->assertUnauthorized();
    }
}
