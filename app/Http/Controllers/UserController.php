<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** User management: accounts, roles, activate / deactivate. Admin only (UserPolicy). */
class UserController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $users = User::query()->search($request->query('q'))
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->query('role')))
            ->when($request->query('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->orderBy('name')->paginate(10)->withQueryString();

        return view('users.index', ['users' => $users, 'roles' => Role::cases()]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('users.form', ['user' => new User(['role' => Role::Cashier, 'is_active' => true]), 'roles' => Role::cases()]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        $user = User::create($request->validated() + ['is_active' => $request->boolean('is_active')]);
        $this->audit->record('user.created', "User created: {$user->name} ({$user->role->value})", $user, [], Arr::only($user->getAttributes(), ['name', 'email', 'employee_id', 'role']));
        Toast::ok("USER CREATED: {$user->name}");

        return redirect()->route('users.index');
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('users.form', ['user' => $user, 'roles' => Role::cases()]);
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        $data = $request->validated();
        if (empty($data['password'])) {
            unset($data['password']);
        }

        // Safety: an admin cannot demote or deactivate their own account.
        if ($user->id === $request->user()->id) {
            $data['role'] = Role::Admin->value;
            $data['is_active'] = true;
        } else {
            $data['is_active'] = $request->boolean('is_active');
        }

        $user->fill($data);
        $new = Arr::except($user->getDirty(), ['password']);
        $old = Arr::only($user->getOriginal(), array_keys($new));
        $passwordChanged = $user->isDirty('password');
        $user->save();

        $this->audit->record('user.updated', "User updated: {$user->name}" . ($passwordChanged ? ' (password changed)' : ''), $user, $old, $new);
        Toast::ok("USER UPDATED: {$user->name}");

        return redirect()->route('users.index');
    }

    public function toggle(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('toggleActive', $user);

        $user->update(['is_active' => !$user->is_active]);
        $state = $user->is_active ? 'activated' : 'deactivated';
        $this->audit->record("user.{$state}", "User {$state}: {$user->name}", $user, [], ['is_active' => $user->is_active]);
        Toast::add("USER " . strtoupper($state) . ": {$user->name}", 'warning');

        return back();
    }
}
