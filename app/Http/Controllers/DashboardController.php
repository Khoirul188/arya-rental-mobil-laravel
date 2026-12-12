<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /** Mengarahkan pengguna ke dashboard sesuai role. */
    public function __invoke(Request $request): RedirectResponse
    {
        foreach (Role::cases() as $role) {
            if ($request->user()->hasRole($role->value)) {
                return redirect()->route($role->dashboardRoute());
            }
        }

        abort(403, 'Akun ini belum memiliki role.');
    }
}
