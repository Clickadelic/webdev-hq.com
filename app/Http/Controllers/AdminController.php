<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAdminUserRequest;
use App\Http\Requests\UpdateAdminUserRequest;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
	public function index(): Response
	{
		return Inertia::render('dashboard/admin/index', [
			'stats' => [
				'usersCount' => User::query()->count(),
				'teamsCount' => Team::query()->count(),
			],
		]);
	}

	public function users(Request $request): Response
	{
		$currentUser = $request->user();
		abort_unless($currentUser instanceof User, 403);

		$users = User::query()
			->withCount([
				'teams',
				'ownedTeams',
				'posts' => fn (Builder $query): Builder => $query->withoutGlobalScopes(),
			])
			->orderBy('name')
			->get(['id', 'name', 'email', 'email_verified_at'])
			->map(fn(User $user): array => [
				'id' => $user->id,
				'name' => $user->name,
				'email' => $user->email,
				'email_verified_at' => $user->email_verified_at,
				'teams_count' => $user->teams_count,
				'owned_teams_count' => $user->owned_teams_count,
				'posts_count' => $user->posts_count,
				'is_platform_admin' => $user->isPlatformAdmin(),
				'is_current_user' => $currentUser->is($user),
				'can_delete' => ! $currentUser->is($user)
					&& $user->owned_teams_count === 0
					&& $user->posts_count === 0,
			]);

		return Inertia::render('dashboard/admin/users/index', [
			'users' => $users,
		]);
	}

	public function storeUser(StoreAdminUserRequest $request): RedirectResponse
	{
		User::create($request->validated());

		return to_route('admin.users.index')->with('success', 'User created.');
	}

	public function updateUser(UpdateAdminUserRequest $request, User $user): RedirectResponse
	{
		$validated = $request->validated();
		$password = $validated['password'] ?? null;
		unset($validated['password']);

		if ($password !== null && $password !== '') {
			$validated['password'] = $password;
		}

		$user->fill($validated);

		if ($user->isDirty('email')) {
			$user->email_verified_at = null;
		}

		$user->save();

		return to_route('admin.users.index')->with('success', 'User updated.');
	}

	public function destroyUser(Request $request, User $user): RedirectResponse
	{
		if ($request->user()?->is($user)) {
			throw ValidationException::withMessages([
				'user' => 'You cannot delete your own account.',
			]);
		}

		if ($user->ownedTeams()->exists()) {
			throw ValidationException::withMessages([
				'user' => "Transfer ownership of this user's teams before deleting the account.",
			]);
		}

		if ($user->posts()->withoutGlobalScopes()->exists()) {
			throw ValidationException::withMessages([
				'user' => "Reassign or delete this user's posts before deleting the account.",
			]);
		}

		$user->delete();

		return to_route('admin.users.index')->with('success', 'User deleted.');
	}

	public function teams(): Response
	{
		$teams = Team::query()
			->with('owner:id,name,email')
			->withCount('members')
			->orderBy('name')
			->get()
			->map(fn(Team $team): array => [
				'id' => $team->id,
				'name' => $team->name,
				'slug' => $team->slug,
				'owner' => [
					'id' => $team->owner->id,
					'name' => $team->owner->name,
					'email' => $team->owner->email,
				],
				'members_count' => $team->members_count,
			]);

		return Inertia::render('dashboard/admin/teams/index', [
			'teams' => $teams,
		]);
	}

	public function teamMembers(Team $team): Response
	{
		return Inertia::render('dashboard/admin/teams/show', [
			'team' => [
				'id' => $team->id,
				'name' => $team->name,
				'slug' => $team->slug,
			],
			'members' => $team->membersWithOwner(),
		]);
	}
}
