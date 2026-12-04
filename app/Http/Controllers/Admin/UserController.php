<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreManagerRequest;
use App\Models\Division;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    /**
     * Display a listing of the users with filtering and pagination.
     */
    public function index(Request $request): Response
    {
        $query = User::with(['role', 'division', 'managedDivisions'])->latest();

        if ($request->filled('role')) {
            $query->whereHas('role', function ($q) use ($request) {
                $q->where('slug', $request->input('role'));
            });
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();
        $divisions = Division::all();
        $roles = Role::all();

        return Inertia::render('Admin/Users/Index', [
            'users' => $users,
            'divisions' => $divisions,
            'roles' => $roles,
            'filters' => [
                'role' => $request->input('role'),
                'search' => $request->input('search'),
            ],
        ]);
    }

    /**
     * Store a newly created manager user and assign supervised divisions.
     */
    public function storeManager(StoreManagerRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $role = Role::where('slug', $request->validated('role_slug'))->firstOrFail();

            $manager = User::create([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'phone_number' => $request->validated('phone_number'),
                'password' => Hash::make($request->validated('password')),
                'role_id' => $role->id,
                'division_id' => null,
                'position' => ucfirst($role->slug),
                'is_active' => true,
            ]);

            // email_verified_at tidak ada di $fillable demi keamanan; isi eksplisit via forceFill
            $manager->forceFill(['email_verified_at' => now()])->save();

            // Ketua memiliki akses ke seluruh divisi tanpa menimpa divisions.manager_id (GPL-111)
            $divisionIds = $request->validated('division_ids') ?? [];
            if ($role->slug !== 'ketua' && ! empty($divisionIds)) {
                Division::whereIn('id', $divisionIds)->update([
                    'manager_id' => $manager->id,
                    'updated_at' => now(),
                ]);
            }
        });

        return redirect()->back()->with('success', 'Akun Manager berhasil dibuat.');
    }

    /**
     * Toggle the active status of a user with Session Kill-Switch.
     */
    public function toggleActive(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        // Session Kill-Switch: Purge active sessions if account was deactivated
        if (! $user->is_active && Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $statusMessage = $user->is_active ? 'Akun berhasil diaktifkan kembali.' : 'Akun berhasil dinonaktifkan.';

        return redirect()->back()->with('success', $statusMessage);
    }
}

