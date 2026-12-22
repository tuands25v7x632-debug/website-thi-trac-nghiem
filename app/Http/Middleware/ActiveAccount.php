<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class ActiveAccount {
    public function handle(Request $request, Closure $next) {
        if (!$request->user() || $request->user()->trang_thai !== 'hoat_dong') {
            Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
            if ($request->expectsJson()) return response()->json(['message'=>'Tài khoản không còn hoạt động.'],403);
            return redirect()->route('login')->withErrors(['email'=>'Tài khoản không còn hoạt động.']);
        }
        return $next($request);
    }
}
