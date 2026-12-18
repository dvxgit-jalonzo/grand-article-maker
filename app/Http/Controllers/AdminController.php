<?php

namespace App\Http\Controllers;

use App\Models\Download;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function showLogin()
    {
        return view('admin.login');
    }

    public function login(Request $request)
    {
        $password = (string) config('app.admin_password');

        if ($password === '' || ! hash_equals($password, (string) $request->input('password'))) {
            return back()->withErrors(['password' => 'Wrong password.']);
        }

        $request->session()->regenerate();
        $request->session()->put('admin', true);

        return redirect()->route('admin.report');
    }

    public function logout(Request $request)
    {
        $request->session()->forget('admin');

        return redirect()->route('admin.login');
    }

    public function members()
    {
        return view('admin.members', [
            'members' => Member::withCount('downloads')->orderBy('name')->get(),
        ]);
    }

    public function addMembers(Request $request)
    {
        $request->validate(['names' => 'required|string|max:20000']);
        $names = collect(preg_split('/\R/', $request->input('names')))->map(fn ($n) => trim($n))->filter()->unique();
        $long = $names->first(fn ($n) => mb_strlen($n) > 60);
        if ($long) {
            return back()->withInput()->withErrors(['names' => "Too long (60 letters at most): $long"]);
        }

        $existing = Member::whereIn('name', $names)->pluck('name');
        $added = $names->diff($existing)->values();
        foreach ($added as $name) {
            Member::create(['name' => $name]);
        }

        return back()->with(['added' => $added->all(), 'existing' => $existing->all()]);
    }

    public function removeMember(Member $member)
    {
        $member->delete();

        return back()->with('status', "Removed $member->name. Their past downloads stay in the report.");
    }

    public function report(Request $request)
    {
        $period = $request->input('period', 'month');
        [$from, $to] = match ($period) {
            'today' => [today(), today()],
            'year' => [today()->startOfYear(), today()],
            'custom' => [
                rescue(fn () => Carbon::parse($request->input('from')), today()->startOfMonth(), false)->startOfDay(),
                rescue(fn () => Carbon::parse($request->input('to')), today(), false)->startOfDay(),
            ],
            default => [today()->startOfMonth(), today()],
        };
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];

        $name = $request->filled('name') ? $request->input('name') : null;
        $counts = Download::whereBetween('created_at', $range)
            ->when($name, fn ($q) => $q->where('name', $name))
            ->select('name', DB::raw('count(*) as total'), DB::raw("sum(kind = 'download') as downloads"), DB::raw("sum(kind = 'share') as shares"))
            ->groupBy('name')->orderByDesc('total')->orderBy('name')->get();

        $logs = Download::whereBetween('created_at', $range)
            ->when($name, fn ($q) => $q->where('name', $name))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.report', [
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'counts' => $counts,
            'idle' => $name ? collect() : Member::whereNotIn('name', $counts->pluck('name'))->orderBy('name')->pluck('name'),
            'logs' => $logs,
            'name' => $name,
            // Members now, plus anyone removed who still has downloads.
            'names' => Member::pluck('name')->merge(Download::distinct()->pluck('name'))->unique()->sort(SORT_NATURAL | SORT_FLAG_CASE)->values(),
        ]);
    }
}
