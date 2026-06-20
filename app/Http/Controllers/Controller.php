<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    protected function requireRole(Request $request, array $roles): void
    {
        $role = $request->user()?->role;
        if (!in_array($role, $roles, true)) {
            abort(403, 'Insufficient VISIORA role.');
        }
    }
}
