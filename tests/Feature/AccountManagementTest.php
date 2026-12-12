<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function validUser(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Guru Baru',
            'email' => 'guru@example.test',
            'role' => 'editor',
            'password' => 'Rahasia12345',
        ], $overrides);
    }

    public function test_returns_403_when_an_editor_manages_accounts(): void
    {
        $editor = User::factory()->create();

        $this->actingAs($editor)->getJson('/api/admin/users')->assertForbidden();
        $this->actingAs($editor)->postJson('/api/admin/users', $this->validUser())->assertForbidden();
        $this->actingAs($editor)->getJson('/api/admin/activity-logs')->assertForbidden();
        $this->actingAs($editor)->getJson('/api/admin/backup')->assertForbidden();
    }

    public function test_returns_401_when_a_guest_lists_accounts(): void
    {
        $this->getJson('/api/admin/users')->assertUnauthorized();
    }

    public function test_admin_lists_accounts_without_password_hashes(): void
    {
        User::factory()->count(2)->create();

        $this->actingAs(User::factory()->admin()->create())
            ->getJson('/api/admin/users')
            ->assertOk()
            ->assertJsonCount(3)
            ->assertJsonMissingPath('0.password');
    }

    public function test_admin_creates_an_editor_account_that_can_log_in(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson('/api/admin/users', $this->validUser())
            ->assertCreated()
            ->assertJsonPath('role', 'editor');

        $this->assertDatabaseHas('users', ['email' => 'guru@example.test', 'role' => 'editor']);

        auth()->logout();

        $this->postJson('/api/admin/login', ['email' => 'guru@example.test', 'password' => 'Rahasia12345'])
            ->assertOk()
            ->assertJsonPath('user.role', 'editor');
    }

    public function test_returns_422_when_the_new_password_is_weak_or_the_email_is_taken(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'ada@example.test']);

        $this->actingAs($admin)
            ->postJson('/api/admin/users', $this->validUser(['password' => 'pendek']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->actingAs($admin)
            ->postJson('/api/admin/users', $this->validUser(['password' => 'hanyahuruftanpaangka']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->actingAs($admin)
            ->postJson('/api/admin/users', $this->validUser(['email' => 'ada@example.test']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_returns_422_when_the_role_is_not_known(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->postJson('/api/admin/users', $this->validUser(['role' => 'superuser']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->deleteJson("/api/admin/users/{$admin->id}")->assertUnprocessable();

        $this->assertModelExists($admin);
    }

    public function test_demoting_the_only_admin_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->putJson("/api/admin/users/{$admin->id}", [
                'name' => $admin->name, 'email' => $admin->email, 'role' => 'editor',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_admin_can_demote_another_admin_when_one_remains(): void
    {
        $admin = User::factory()->admin()->create();
        $other = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->putJson("/api/admin/users/{$other->id}", [
                'name' => $other->name, 'email' => $other->email, 'role' => 'editor',
            ])
            ->assertOk();

        $this->assertSame('editor', $other->fresh()->role);
    }

    public function test_admin_resets_another_users_password(): void
    {
        $admin = User::factory()->admin()->create();
        $editor = User::factory()->create(['email' => 'guru@example.test']);

        $this->actingAs($admin)
            ->putJson("/api/admin/users/{$editor->id}", [
                'name' => $editor->name, 'email' => $editor->email, 'role' => 'editor', 'password' => 'PasswordBaru123',
            ])
            ->assertOk();

        auth()->logout();

        $this->postJson('/api/admin/login', ['email' => 'guru@example.test', 'password' => 'PasswordBaru123'])->assertOk();
    }

    public function test_forgetting_sessions_removes_only_that_users_database_sessions(): void
    {
        config(['session.driver' => 'database']);
        $user = User::factory()->create();
        $other = User::factory()->create();

        foreach ([['a', $user->id], ['b', $user->id], ['c', $other->id]] as [$id, $userId]) {
            DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'payload' => '', 'last_activity' => time()]);
        }

        $user->forgetSessions('b');

        $this->assertDatabaseMissing('sessions', ['id' => 'a']);
        $this->assertDatabaseHas('sessions', ['id' => 'b']);
        $this->assertDatabaseHas('sessions', ['id' => 'c']);
    }

    public function test_user_changes_their_own_password(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/admin/password', [
                'current_password' => 'password',
                'password' => 'KataSandiBaru99',
                'password_confirmation' => 'KataSandiBaru99',
            ])
            ->assertOk();

        $this->assertTrue(password_verify('KataSandiBaru99', $user->fresh()->password));
    }

    public function test_returns_422_when_the_current_password_is_wrong_or_confirmation_differs(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->putJson('/api/admin/password', [
                'current_password' => 'salah',
                'password' => 'KataSandiBaru99',
                'password_confirmation' => 'KataSandiBaru99',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->actingAs($user)
            ->putJson('/api/admin/password', [
                'current_password' => 'password',
                'password' => 'KataSandiBaru99',
                'password_confirmation' => 'beda',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_login_logout_and_failed_logins_are_logged(): void
    {
        $user = User::factory()->create(['email' => 'guru@example.test']);

        $this->postJson('/api/admin/login', ['email' => 'guru@example.test', 'password' => 'salah'])->assertUnauthorized();
        $this->postJson('/api/admin/login', ['email' => 'guru@example.test', 'password' => 'password'])->assertOk();
        $this->postJson('/api/admin/logout')->assertOk();

        $this->assertDatabaseHas('activity_logs', ['action' => 'login_failed', 'user_id' => null]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'login', 'user_id' => $user->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'logout', 'user_id' => $user->id]);
    }

    public function test_content_changes_are_logged_with_the_acting_user(): void
    {
        $editor = User::factory()->create(['name' => 'Bu Guru']);

        $this->actingAs($editor)->postJson('/api/articles', [
            'title' => 'Berita Log', 'category' => 'Prestasi', 'author' => 'Humas', 'date_label' => 'Rabu',
            'body_html' => '<p>Isi</p>',
        ])->assertCreated();

        $log = ActivityLog::where('action', 'article_create')->firstOrFail();

        $this->assertSame('Bu Guru', $log->user_name);
        $this->assertStringContainsString('Berita Log', $log->description);
    }

    public function test_admin_reads_the_activity_log_newest_first(): void
    {
        ActivityLog::create(['action' => 'login', 'description' => 'Pertama', 'user_name' => 'A']);
        ActivityLog::create(['action' => 'logout', 'description' => 'Kedua', 'user_name' => 'A']);

        $this->actingAs(User::factory()->admin()->create())
            ->getJson('/api/admin/activity-logs')
            ->assertOk()
            ->assertJsonPath('0.description', 'Kedua')
            ->assertJsonMissingPath('0.user_id');
    }

    public function test_old_activity_logs_are_pruned(): void
    {
        $old = ActivityLog::create(['action' => 'login', 'description' => 'Lama']);
        $old->forceFill(['created_at' => now()->subMonths(7)])->save();
        ActivityLog::create(['action' => 'login', 'description' => 'Baru']);

        $this->artisan('model:prune', ['--model' => ActivityLog::class])->assertSuccessful();

        $this->assertSame(['Baru'], ActivityLog::pluck('description')->all());
    }
}
