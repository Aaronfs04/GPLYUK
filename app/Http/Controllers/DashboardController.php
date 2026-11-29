<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Redirect authenticated users to their role-specific dashboard.
     */
    public function index(Request $request): RedirectResponse|Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if ($user->hasRole('admin')) {
            return redirect()->route('admin.dashboard');
        }

        if ($user->hasRole(['ketua', 'sekretaris', 'bendahara'])) {
            return redirect()->route('manager.dashboard');
        }

        if ($user->hasRole('volunteer')) {
            return redirect()->route('volunteer.dashboard');
        }

        if ($user->hasRole('pending')) {
            return redirect()->route('volunteer.apply');
        }

        return Inertia::render('Dashboard');
    }
}
