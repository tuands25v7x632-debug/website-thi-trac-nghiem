<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
class ActiveAccount {
    public function handle(Request $request, Closure $next) {
        $user = $request->user();
        if (!$user || $user->trashed() || $user->trang_thai !== 'hoat_dong'
            || (int) $request->session()->get('phien_dang_nhap', 0) !== (int) $user->phien_dang_nhap) {
            Auth::logout(); $request->session()->invalidate(); $request->session()->regenerateToken();
            if ($request->expectsJson()) return response()->json(['message'=>'Phiên đăng nhập hết hiệu lực hoặc tài khoản bị khóa.'],403);
            return redirect()->route('login')->withErrors(['email'=>'Phiên đăng nhập hết hiệu lực hoặc tài khoản bị khóa.']);
        }
        return $next($request);
    }
}
