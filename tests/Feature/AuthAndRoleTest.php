<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use App\Services\GoogleSheetReklameSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::put(GoogleSheetReklameSync::CACHE_COOLDOWN_KEY, true, now()->addMinutes(5));
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->getJson('/reklames/search?q=Karawang')->assertStatus(401);
    }

    public function test_registered_user_becomes_pending_admin_and_cannot_login_until_approved(): void
    {
        $registerResponse = $this->post('/register', [
            'name' => 'Petugas Baru',
            'email' => 'petugas@pupr.go.id',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $registerResponse->assertRedirect(route('login'));

        $user = User::query()->where('email', 'petugas@pupr.go.id')->first();
        $this->assertNotNull($user);
        $this->assertSame(User::ROLE_ADMIN, $user->role);
        $this->assertSame(User::STATUS_PENDING, $user->status);

        // Pending user cannot log in
        $loginAttempt = $this->post('/login', [
            'email' => 'petugas@pupr.go.id',
            'password' => 'secret123',
        ]);
        $loginAttempt->assertSessionHasErrors('email');
        $this->assertGuest();

        // Super Admin approves user
        $superAdmin = User::factory()->superAdmin()->create();
        $this->actingAs($superAdmin)
            ->patch(route('admin.users.approve', $user))
            ->assertRedirect();

        $user->refresh();
        $this->assertSame(User::STATUS_APPROVED, $user->status);
        $this->assertSame($superAdmin->id, $user->approved_by);

        // Logout super admin and test newly approved admin login
        $this->post('/logout');

        $this->post('/login', [
            'email' => 'petugas@pupr.go.id',
            'password' => 'secret123',
        ])->assertRedirect(route('reklames.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_rejected_user_cannot_login(): void
    {
        User::factory()->create([
            'email' => 'ditolak@pupr.go.id',
            'password' => Hash::make('secret123'),
            'status' => User::STATUS_REJECTED,
        ]);

        $this->post('/login', [
            'email' => 'ditolak@pupr.go.id',
            'password' => 'secret123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_access_dashboard_but_cannot_access_super_admin_pages(): void
    {
        $admin = User::factory()->create([
            'role' => User::ROLE_ADMIN,
            'status' => User::STATUS_APPROVED,
        ]);

        $this->actingAs($admin);

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Peta Lokasi Reklame')
            ->assertSee('Perbarui Data Sheet')
            ->assertDontSee('Kelola Akun Petugas')
            ->assertDontSee('Data Terhapus')
            ->assertDontSee('Catatan Aktivitas');
        $this->get(route('admin.users.index'))->assertStatus(403);
        $this->get(route('admin.archived-reklames.index'))->assertStatus(403);
        $this->get(route('admin.activity-logs'))->assertStatus(403);
    }

    public function test_super_admin_can_manage_users_and_view_activity_logs(): void
    {
        $superAdmin = User::factory()->superAdmin()->create(['name' => 'Ketua Tim']);
        $targetUser = User::factory()->pending()->create(['name' => 'Calon Admin']);

        $this->actingAs($superAdmin);

        $this->get(route('admin.users.index'))
            ->assertStatus(200)
            ->assertSee('Calon Admin');

        $this->post(route('admin.users.store'), [
            'name' => 'Admin Langsung',
            'email' => 'langsung@pupr.go.id',
            'password' => 'password123',
            'role' => User::ROLE_ADMIN,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'langsung@pupr.go.id',
            'status' => User::STATUS_APPROVED,
        ]);

        $this->patch(route('admin.users.reject', $targetUser))->assertRedirect();
        $this->assertSame(User::STATUS_REJECTED, $targetUser->fresh()->status);

        $this->patch(route('admin.users.role', $targetUser), ['role' => User::ROLE_SUPER_ADMIN])->assertRedirect();
        $this->assertSame(User::ROLE_SUPER_ADMIN, $targetUser->fresh()->role);

        $this->patch(route('admin.users.reset-password', $targetUser), [
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ])->assertRedirect();
        $this->assertTrue(Hash::check('newpass123', $targetUser->fresh()->password));

        $this->delete(route('admin.users.destroy', $targetUser))->assertRedirect();
        $this->assertDatabaseMissing('users', ['id' => $targetUser->id]);

        $this->get(route('admin.activity-logs'))
            ->assertStatus(200)
            ->assertSee('user_create')
            ->assertSee('user_delete');

        $this->assertGreaterThanOrEqual(5, ActivityLog::query()->count());
    }
}

