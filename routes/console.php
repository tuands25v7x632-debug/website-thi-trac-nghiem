<?php
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\ExamService;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
Artisan::command('exam:expire',function(){ $this->info('Đã chốt '.app(ExamService::class)->expireDue().' lượt thi hết giờ.'); })->purpose('Chốt lượt thi quá hạn');
Schedule::command('exam:expire')->everyMinute()->withoutOverlapping();
Artisan::command('quiz:admin {email} {--name=Quản trị viên}',function(){
 $email=strtolower($this->argument('email'));if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>100){$this->error('Email không hợp lệ.');return 1;}
 if(User::withTrashed()->where('email',$email)->exists()){$this->error('Email đã tồn tại.');return 1;}
 $password=$this->secret('Mật khẩu quản trị (ít nhất 8 ký tự)');
 if(!is_string($password)||strlen($password)<8||strlen($password)>72){$this->error('Mật khẩu không hợp lệ.');return 1;}
 User::create(['ho_ten'=>$this->option('name'),'email'=>$email,'mat_khau'=>Hash::make($password),'vai_tro'=>'admin','trang_thai'=>'hoat_dong']);$this->info('Đã tạo tài khoản quản trị.');return 0;
})->purpose('Tạo quản trị viên đầu tiên với mật khẩu tự chọn');
