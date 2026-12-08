<?php

// Model vai trò tài khoản như quản trị viên, nhân viên hoặc khách hàng.
// Vai trò liên kết với các quyền thông qua bảng role_permissions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VaiTro extends Model
{
    use HasFactory;
    
    protected $table = 'roles';

    protected $fillable = ['name'];

    public function permissions()
    {
        return $this->belongsToMany(QuyenHan::class, 'role_permissions', 'role_id', 'permission_id');
    }
}
