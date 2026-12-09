<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckAttendance
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::check() && Auth::user()->hasRole('Helpdesk')) {
            $now = \Carbon\Carbon::now('Asia/Jakarta');
            $logicalNow = $now->copy()->subMinutes(75);
            $startOfLogicalDay = \Carbon\Carbon::parse($logicalNow->format('Y-m-d') . ' 01:15:00', 'Asia/Jakarta');
            $endOfLogicalDay = $startOfLogicalDay->copy()->addDay()->subSecond();

            // Wajib absen masuk pada hari logis berjalan, atau masih dalam shift malam (Shift 3) yang aktif
            $hasAbsen = \App\Models\Attendance::where('user_id', Auth::id())
                ->whereIn('check_in', ['Shift 1', 'Shift 2', 'Shift 3'])
                ->where(function ($query) use ($startOfLogicalDay, $endOfLogicalDay, $now) {
                    $query->whereBetween('date_check_in', [$startOfLogicalDay, $endOfLogicalDay])
                          ->orWhere(function ($q) use ($now) {
                              $q->where('check_in', 'Shift 3')
                                ->where('date_check_in', '>=', $now->copy()->subHours(12))
                                ->where(function ($co) {
                                    $co->whereNull('check_out')->orWhere('check_out', '');
                                });
                          });
                })
                ->exists();

            if (!$hasAbsen &&
                $request->isMethod('GET') &&
                !$request->routeIs('helpdesk.attendance.*') &&
                !$request->is('logout') &&
                !$request->is('favicon.ico') &&
                !$request->ajax() &&
                !$request->expectsJson()
            ) {
                return redirect()->route('helpdesk.attendance.index')
                    ->with('warning', 'Anda belum absen hari ini. Silakan masuk terlebih dahulu.');
            }
        }

        return $next($request);
    }
}
