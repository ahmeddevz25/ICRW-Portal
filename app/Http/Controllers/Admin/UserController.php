<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use App\Helpers\ActivityLogger;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $roles = Role::orderBy('priority')->get();

        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            $query = User::with('roles');

            // Role filter
            if ($request->filled('role_filter')) {
                $roleName = $request->role_filter;
                $query->whereHas('roles', function ($q) use ($roleName) {
                    $q->where('name', $roleName)->orWhere('slug', $roleName);
                });
            }

            // Global search
            $search = $request->input('search.value');
            if (!empty($search)) {
                $like = config('database.default') === 'pgsql' ? 'ilike' : 'like';
                $query->where(function ($q) use ($search, $like) {
                    $q->where('name', $like, "%{$search}%")
                      ->orWhere('email', $like, "%{$search}%")
                      ->orWhere('phone', $like, "%{$search}%");
                });
            }

            $totalRecords = User::count();
            $filteredRecords = $query->count();

            $start = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 10);
            $users = $query->skip($start)->take($length)->latest('id')->get();

            $data = [];
            foreach ($users as $i => $u) {
                $primaryRole = $u->roles->first();
                $roleName = $primaryRole ? $primaryRole->name : 'No Role';
                $initial = strtoupper(substr($u->name, 0, 1));

                $nameHtml = '
                    <div class="d-flex align-items-center gap-2">
                        <div class="avatar bg-label-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; font-weight: 700;">
                            ' . e($initial) . '
                        </div>
                        <div>
                            <span class="fw-bold text-dark d-block">' . e($u->name) . '</span>
                            ' . ($u->isSuperAdmin() ? '<small class="text-warning fw-semibold"><i class="bx bxs-crown"></i> Super Admin</small>' : '') . '
                        </div>
                    </div>';

                $roleBadge = $primaryRole && $primaryRole->is_system
                    ? '<span class="badge bg-label-warning fw-bold">' . e($roleName) . '</span>'
                    : '<span class="badge bg-label-primary">' . e($roleName) . '</span>';

                $deleteUrl = route('users.destroy', $u->id);
                $toggleUrl = route('users.toggle-status', $u->id);
                $isSelf = $u->id === Auth::id();

                if ($isSelf) {
                    $statusBadge = '
                        <div class="d-inline-flex align-items-center gap-1.5 px-2.5 py-1 rounded-pill" style="background: #ecfdf5; border: 1px solid #a7f3d0; font-size: 11.5px; font-weight: 600; color: #047857;" title="Your active admin account">
                            <i class="bx bx-lock-alt" style="font-size: 13px;"></i>
                            <span>Active</span>
                        </div>';
                } else {
                    $checked = $u->is_active ? 'checked' : '';
                    $labelColor = $u->is_active ? '#047857' : '#b91c1c';
                    $labelBg = $u->is_active ? '#ecfdf5' : '#fef2f2';
                    $labelBorder = $u->is_active ? '#a7f3d0' : '#fecaca';
                    $labelText = $u->is_active ? 'Active' : 'Inactive';
                    $statusBadge = '
                        <div class="d-inline-flex align-items-center gap-2 px-2.5 py-1 rounded-pill user-status-pill" style="background: ' . $labelBg . '; border: 1px solid ' . $labelBorder . '; transition: all 0.2s ease;">
                            <div class="form-check form-switch m-0 p-0 d-flex align-items-center" style="min-height: auto;">
                                <input class="form-check-input m-0 toggle-user-status-switch" type="checkbox" role="switch"
                                    data-url="' . $toggleUrl . '"
                                    data-name="' . e($u->name) . '"
                                    ' . $checked . '
                                    style="cursor: pointer; width: 2.2rem; height: 1.15rem;"
                                    title="Switch to ' . ($u->is_active ? 'deactivate' : 'activate') . ' ' . e($u->name) . '">
                            </div>
                            <span class="fw-semibold user-status-label" style="font-size: 11.5px; color: ' . $labelColor . '; min-width: 48px; text-align: left;">' . $labelText . '</span>
                        </div>';
                }

                $actions = '
                    <div class="d-flex justify-content-center gap-2">
                        <button class="btn btn-sm btn-icon btn-outline-primary editUserBtn" 
                            data-id="' . $u->id . '" 
                            data-name="' . e($u->name) . '" 
                            data-email="' . e($u->email) . '" 
                            data-phone="' . e($u->phone ?? '') . '" 
                            data-role="' . e($roleName) . '" 
                            data-active="' . ($u->is_active ? '1' : '0') . '" 
                            data-bs-toggle="modal" 
                            data-bs-target="#userModal" 
                            title="Edit User">
                            <i class="bx bx-edit"></i>
                        </button>';

                if (!$isSelf) {
                    $actions .= '
                        <button class="btn btn-sm btn-icon btn-outline-danger delete-user-ajax-btn" 
                            data-url="' . $deleteUrl . '" 
                            data-name="' . e($u->name) . '" 
                            title="Delete User">
                            <i class="bx bx-trash"></i>
                        </button>';
                } else {
                    $actions .= '
                        <button class="btn btn-sm btn-icon btn-outline-secondary" disabled title="Cannot delete self">
                            <i class="bx bx-lock"></i>
                        </button>';
                }

                $actions .= '</div>';

                $data[] = [
                    'index'   => $start + $i + 1,
                    'name'    => $nameHtml,
                    'email'   => e($u->email),
                    'phone'   => e($u->phone ?? '—'),
                    'roles'   => $roleBadge,
                    'status'  => $statusBadge,
                    'actions' => $actions,
                ];
            }

            return response()->json([
                'draw'            => (int) $request->input('draw'),
                'recordsTotal'    => $totalRecords,
                'recordsFiltered' => $filteredRecords,
                'data'            => $data,
            ]);
        }

        $usersList = User::with('roles')->latest('id')->get()->map(function ($u) {
            $primaryRole = $u->roles->first();
            return [
                'id'             => $u->id,
                'name'           => $u->name,
                'email'          => $u->email,
                'phone'          => $u->phone,
                'education'      => $u->education,
                'is_active'      => (bool) $u->is_active,
                'is_super_admin' => $u->isSuperAdmin(),
                'role_name'      => $primaryRole?->name ?? 'No Role',
                'role_slug'      => $primaryRole?->slug ?? '',
                'role_is_system' => (bool) ($primaryRole?->is_system ?? false),
                'created_at'     => $u->created_at?->timezone(config('app.timezone', 'Asia/Karachi'))->format('d M Y'),
            ];
        })->values();

        return Inertia::render('Admin/Users/Index', [
            'users' => $usersList,
            'roles' => $roles->map(fn ($r) => [
                'id'        => $r->id,
                'name'      => $r->name,
                'slug'      => $r->slug,
                'is_system' => (bool) $r->is_system,
            ])->values(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone'     => ['nullable', 'string', 'max:30'],
            'password'  => ['required', 'string', 'min:6'],
            'role'      => ['nullable', 'string'],
            'roles'     => ['nullable'],
            'is_active' => ['nullable'],
        ]);

        $user = User::create([
            'name'              => $validated['name'],
            'email'             => $validated['email'],
            'phone'             => $validated['phone'] ?? null,
            'password'          => Hash::make($validated['password']),
            'is_active'         => $request->boolean('is_active', true),
            'email_verified_at' => now(),
        ]);

        // Attach role (Prevent non-Super-Admin from assigning Super Admin role)
        $roleInput = $validated['role'] ?? $validated['roles'] ?? null;
        if ($roleInput) {
            $role = $this->resolveRolesFromInput($roleInput);

            if (!Auth::user()->isSuperAdmin() && $role->contains('slug', 'super-admin')) {
                $user->delete();
                if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
                    return response()->json(['message' => 'Forbidden: Only a Super Administrator can assign the Super Admin role.'], 403);
                }
                return back()->with('error', 'Forbidden: Only a Super Administrator can assign the Super Admin role.');
            }

            if ($role->isNotEmpty()) {
                $user->roles()->sync($role->pluck('id'));
            }
        }

        ActivityLogger::log('Users', 'CREATE', "Created administrative user: {$user->name} ({$user->email})");

        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            return response()->json([
                'success' => true,
                'message' => "User '{$user->name}' created successfully.",
            ]);
        }

        return redirect()->route('users.index')->with('success', "User '{$user->name}' created successfully.");
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // Prevent non-Super-Admin from modifying a Super Admin account
        if ($user->isSuperAdmin() && !Auth::user()->isSuperAdmin()) {
            if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
                return response()->json(['message' => 'Forbidden: Only a Super Administrator can modify a Super Admin account.'], 403);
            }
            return back()->with('error', 'Forbidden: Only a Super Administrator can modify a Super Admin account.');
        }

        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'phone'     => ['nullable', 'string', 'max:30'],
            'password'  => ['nullable', 'string', 'min:6'],
            'role'      => ['nullable', 'string'],
            'roles'     => ['nullable'],
            'is_active' => ['nullable'],
        ]);

        // Check role escalation before saving
        $roleInput = $validated['role'] ?? $validated['roles'] ?? null;
        $resolvedRoles = collect();
        if ($roleInput) {
            $resolvedRoles = $this->resolveRolesFromInput($roleInput);

            if (!Auth::user()->isSuperAdmin() && $resolvedRoles->contains('slug', 'super-admin')) {
                if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
                    return response()->json(['message' => 'Forbidden: Only a Super Administrator can assign the Super Admin role.'], 403);
                }
                return back()->with('error', 'Forbidden: Only a Super Administrator can assign the Super Admin role.');
            }
        }

        $data = [
            'name'      => $validated['name'],
            'email'     => $validated['email'],
            'phone'     => $validated['phone'] ?? null,
            'is_active' => $user->id === Auth::id() ? true : $request->boolean('is_active', false),
        ];

        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        // Sync role
        if ($resolvedRoles->isNotEmpty()) {
            $user->roles()->sync($resolvedRoles->pluck('id'));
        }

        ActivityLogger::log('Users', 'UPDATE', "Updated user details for: {$user->name}");

        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            return response()->json([
                'success' => true,
                'message' => "User '{$user->name}' updated successfully.",
            ]);
        }

        return redirect()->route('users.index')->with('success', "User '{$user->name}' updated successfully.");
    }

    public function destroy(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($user->id === Auth::id()) {
            if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
                return response()->json(['message' => 'Security warning: You cannot delete your own administrative account.'], 403);
            }
            return back()->with('error', 'Security warning: You cannot delete your own administrative account.');
        }

        if ($user->isSuperAdmin() && !Auth::user()->isSuperAdmin()) {
            if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
                return response()->json(['message' => 'Forbidden: Only a Super Administrator can delete a Super Admin account.'], 403);
            }
            return back()->with('error', 'Forbidden: Only a Super Administrator can delete a Super Admin account.');
        }

        if ($user->isSuperAdmin() && User::whereHas('roles', fn($q) => $q->where('slug', 'super-admin'))->count() <= 1) {
            if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
                return response()->json(['message' => 'Cannot delete the sole surviving Super Administrator account.'], 403);
            }
            return back()->with('error', 'Cannot delete the sole surviving Super Administrator account.');
        }

        $name = $user->name;
        $user->roles()->detach();
        $user->delete();

        ActivityLogger::log('Users', 'DELETE', "Deleted user account: {$name}");

        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            return response()->json([
                'success' => true,
                'message' => "User '{$name}' was deleted successfully.",
            ]);
        }

        return redirect()->route('users.index')->with('success', "User '{$name}' was deleted permanently.");
    }

    /**
     * PostgreSQL-safe role lookup by numeric ID, slug, or name.
     */
    private function resolveRolesFromInput($roleInput)
    {
        $items = is_array($roleInput) ? $roleInput : [$roleInput];
        $numericIds = [];
        $strings = [];

        foreach ($items as $item) {
            if ($item === null || $item === '') {
                continue;
            }
            if (is_numeric($item) && ctype_digit((string) $item)) {
                $numericIds[] = (int) $item;
            } else {
                $strings[] = (string) $item;
            }
        }

        if (empty($numericIds) && empty($strings)) {
            return collect();
        }

        return Role::where(function ($q) use ($numericIds, $strings) {
            if (!empty($numericIds)) {
                $q->whereIn('id', $numericIds);
            }
            if (!empty($strings)) {
                $method = !empty($numericIds) ? 'orWhereIn' : 'whereIn';
                $q->{$method}('name', $strings)->orWhereIn('slug', $strings);
            }
        })->get();
    }

    public function toggleStatus(Request $request, User $user)
    {
        if ($user->id === Auth::id()) {
            if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
                return response()->json(['success' => false, 'message' => 'You cannot deactivate your own account.'], 403);
            }
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if ($user->isSuperAdmin() && !Auth::user()->isSuperAdmin()) {
            if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
                return response()->json(['success' => false, 'message' => 'Forbidden: Only a Super Administrator can change a Super Admin account status.'], 403);
            }
            return back()->with('error', 'Forbidden: Only a Super Administrator can change a Super Admin account status.');
        }

        $user->is_active = !$user->is_active;
        $user->save();

        $statusText = $user->is_active ? 'activated' : 'deactivated';
        ActivityLogger::log('Users', 'STATUS_CHANGE', "User account {$user->name} was {$statusText}.");

        if (($request->ajax() || $request->wantsJson()) && !$request->header('X-Inertia')) {
            return response()->json([
                'success'   => true,
                'is_active' => (bool) $user->is_active,
                'message'   => "User '{$user->name}' has been {$statusText}.",
            ]);
        }

        return back()->with('success', "User '{$user->name}' has been {$statusText}.");
    }
}
