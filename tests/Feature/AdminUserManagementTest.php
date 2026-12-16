<?php

use App\Models\Post;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

function createPlatformAdminForUserManagementTests(): User
{
    $admin = User::factory()->create();
    $team = Team::query()->create([
        'owner_id' => $admin->id,
        'name' => 'Admin Team',
        'slug' => 'admin-team',
    ]);
    $role = Role::query()->create([
        'name' => 'admin',
        'guard_name' => 'web',
        'team_id' => $team->id,
    ]);

    app(PermissionRegistrar::class)->setPermissionsTeamId($team->id);
    $admin->assignRole($role);
    app(PermissionRegistrar::class)->setPermissionsTeamId(null);

    return $admin;
}

test('platform admins can create users', function () {
    $admin = createPlatformAdminForUserManagementTests();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'New User',
            'email' => 'new-user@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])
        ->assertRedirect(route('admin.users.index'));

    $user = User::query()->where('email', 'new-user@example.com')->firstOrFail();

    expect(Hash::check('secure-password', $user->password))->toBeTrue()
        ->and($user->email_verified_at)->toBeNull();
});

test('platform admins can update users and changed emails become unverified', function () {
    $admin = createPlatformAdminForUserManagementTests();
    $user = User::factory()->create([
        'email' => 'old-email@example.com',
        'email_verified_at' => now(),
        'password' => Hash::make('old-password'),
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $user), [
            'name' => 'Updated User',
            'email' => 'updated-email@example.com',
            'password' => '',
            'password_confirmation' => '',
        ])
        ->assertRedirect(route('admin.users.index'));

    $user->refresh();

    expect($user->name)->toBe('Updated User')
        ->and($user->email)->toBe('updated-email@example.com')
        ->and($user->email_verified_at)->toBeNull()
        ->and(Hash::check('old-password', $user->password))->toBeTrue();
});

test('platform admins can delete users without dependent content but not themselves', function () {
    $admin = createPlatformAdminForUserManagementTests();
    $user = User::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertSessionHasErrors('user');

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $user))
        ->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseMissing('users', ['id' => $user->id]);
});

test('users with owned teams or authored posts cannot be deleted', function () {
    $admin = createPlatformAdminForUserManagementTests();
    $teamOwner = User::factory()->create();
    $postAuthor = User::factory()->create();

    Team::query()->create([
        'owner_id' => $teamOwner->id,
        'name' => 'Owned Team',
        'slug' => 'owned-team',
    ]);

    Post::query()->create([
        'title' => 'Authored post',
        'slug' => 'authored-post',
        'content' => 'Post content',
        'created_by' => $postAuthor->id,
    ]);

    foreach ([$teamOwner, $postAuthor] as $user) {
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $user))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    $this->assertDatabaseHas('teams', ['owner_id' => $teamOwner->id]);
    $this->assertDatabaseHas('posts', ['created_by' => $postAuthor->id]);
});

test('non-admin users cannot create admin-managed users', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.users.store'), [
            'name' => 'Unauthorized User',
            'email' => 'unauthorized@example.com',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])
        ->assertForbidden();
});
