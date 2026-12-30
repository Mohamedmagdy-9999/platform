<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\TeamLog;
use Illuminate\Http\Request;

/** Signing in and out of the admin panel. */
class AdminAuthController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|max:255',
        ]);

        if (auth()->guard('admin')->attempt($data)) {
            $request->session()->regenerate();
            TeamLog::record(auth()->guard('admin')->user(), 'login', 'account');

            return redirect()->route('admin.platform.index');
        }

        // A wrong password for an existing admin account is worth seeing
        TeamLog::record(Admin::where('email', $data['email'])->first(), 'failed_login', 'account');

        return back()->with('error_message', 'Invalid password');
    }

    public function logout()
    {
        auth()->guard('admin')->logout();
        session()->regenerate();

        return redirect()->route('signin');
    }
}
