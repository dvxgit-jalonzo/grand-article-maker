<?php

namespace App\Http\Middleware;

use App\Models\Member;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MemberOnly
{
    // Everyone signs in again each day: a login is good until the next 4:00 AM (Manila time).
    public const RESET_HOUR = 4;

    public static function lastReset(): Carbon
    {
        $reset = now()->setTime(self::RESET_HOUR, 0);

        return $reset->isFuture() ? $reset->subDay() : $reset;
    }

    public function handle(Request $request, Closure $next)
    {
        $since = $request->session()->get('member_since');
        $member = $since >= self::lastReset()->timestamp ? Member::find($request->session()->get('member_id')) : null;

        if (! $member) {
            $request->session()->forget(['member_id', 'member_since']);

            return $request->expectsJson() ? response()->json(['message' => 'Sign in again.'], 401) : redirect()->route('login');
        }

        $request->attributes->set('member', $member);

        return $next($request);
    }
}
