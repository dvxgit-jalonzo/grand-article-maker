<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    public function show()
    {
        return view('login');
    }

    public function login(Request $request)
    {
        $name = trim((string) $request->input('name'));
        // Exact match: SQLite's = is case-sensitive.
        $member = $name === '' ? null : Member::where('name', $name)->first();

        if (! $member) {
            return back()->withInput()->withErrors(['name' => 'This name is not on the list. Type it exactly as in RP, with the same capital letters.']);
        }

        $request->session()->regenerate();
        $request->session()->put(['member_id' => $member->id, 'member_since' => now()->timestamp]);

        return redirect('/');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['member_id', 'member_since']);
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
