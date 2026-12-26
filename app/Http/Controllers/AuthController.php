<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
class AuthController {
 public function loginForm(){return view('auth.login');}
 public function registerForm(){return view('auth.register');}
 public function login(Request $r){
  $data=$r->validate(['email'=>'required|email|max:100','password'=>'required|string|max:255']);
  if (!Auth::attempt(['email'=>strtolower($data['email']),'password'=>$data['password'],'trang_thai'=>'hoat_dong'])) return back()->withErrors(['email'=>'Email, mật khẩu hoặc trạng thái tài khoản không hợp lệ.'])->onlyInput('email');
  $r->session()->regenerate();
  $r->session()->put('phien_dang_nhap',(int)$r->user()->phien_dang_nhap);
  return redirect()->intended($r->user()->canManage()?route('admin.dashboard'):route('home'));
 }
 public function register(Request $r){
  $r->merge(['email'=>strtolower((string)$r->input('email'))]);
  $data=$r->validate(['ho_ten'=>'required|string|max:100','email'=>'required|email|max:100|unique:nguoi_dung,email','password'=>'required|string|min:8|max:72|confirmed']);
  $user=User::create(['ho_ten'=>$data['ho_ten'],'email'=>$data['email'],'mat_khau'=>Hash::make($data['password']),'vai_tro'=>'sinh_vien','trang_thai'=>'hoat_dong']);
  Auth::login($user);$r->session()->regenerate();
  $r->session()->put('phien_dang_nhap',0);
  return redirect()->route('home')->with('success','Đăng ký thành công.');
 }
 public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('home');}
 public function profile(Request $r){return view('student.profile',['user'=>$r->user()]);}
 public function updateProfile(Request $r){
  $r->merge(['email'=>strtolower((string)$r->input('email'))]);
  $data=$r->validate(['ho_ten'=>'required|string|max:100','email'=>['required','email','max:100',Rule::unique('nguoi_dung','email')->ignore($r->user()->id)],'current_password'=>'nullable|required_with:password|current_password','password'=>'nullable|string|min:8|max:72|confirmed']);
  $r->user()->ho_ten=$data['ho_ten'];$r->user()->email=$data['email'];
  if (!empty($data['password'])) {$r->user()->mat_khau=Hash::make($data['password']);}
  $r->user()->save();return back()->with('success','Đã cập nhật tài khoản.');
 }
}
