<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Login', [
            'canResetPassword' => Route::has('password.request'),
            'status' => session('status'),
        ]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();

        // Default role-specific destination
        $defaultRoute = route('dashboard', absolute: false);

        if ($user && $user->role) {
            $roleSlug = $user->role->slug;

            if ($roleSlug === 'admin' && Route::has('admin.events.index')) {
                $defaultRoute = route('admin.events.index', absolute: false);
            } elseif (in_array($roleSlug, ['ketua', 'sekretaris', 'bendahara']) && Route::has('attendance.portal')) {
                $defaultRoute = route('attendance.portal', absolute: false);
            } elseif ($roleSlug === 'volunteer' && Route::has('volunteer.dashboard')) {
                $defaultRoute = route('volunteer.dashboard', absolute: false);
            } elseif ($roleSlug === 'pending' && Route::has('volunteer.apply')) {
                $defaultRoute = route('volunteer.apply', absolute: false);
            }
        }

        // Validate intended URL against user role to prevent cross-role 403 bounces
        $intendedUrl = $request->session()->pull('url.intended');

        if ($intendedUrl && $user) {
            $intendedPath = parse_url($intendedUrl, PHP_URL_PATH) ?: '';

            $isIllegalAdminAccess = str_starts_with($intendedPath, '/admin') && ! $user->hasRole('admin');
            $isIllegalManagerAccess = (str_starts_with($intendedPath, '/portal') || str_starts_with($intendedPath, '/manager')) && ! $user->isManager();
            $isIllegalVolunteerAccess = str_starts_with($intendedPath, '/dashboard/relawan') && ! $user->hasRole('volunteer');
            $isIllegalPendingAccess = str_starts_with($intendedPath, '/daftar-relawan') && ! $user->hasRole('pending');

            if (! $isIllegalAdminAccess && ! $isIllegalManagerAccess && ! $isIllegalVolunteerAccess && ! $isIllegalPendingAccess && $intendedPath !== '/dashboard') {
                return redirect()->to($intendedUrl);
            }
        }

        return redirect()->to($defaultRoute);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
