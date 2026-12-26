<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable {
    use SoftDeletes;

    protected $table = 'nguoi_dung';
    public $timestamps = false;
    protected $fillable = ['ho_ten','email','mat_khau','vai_tro','trang_thai'];
    protected $hidden = ['mat_khau','remember_token'];
    public function getAuthPasswordName(): string { return 'mat_khau'; }
    public function getAuthPassword(): string { return $this->mat_khau; }
    public function isAdmin(): bool { return $this->vai_tro === 'admin'; }
    public function canManage(): bool { return in_array($this->vai_tro,['admin','giao_vien'],true); }
}
