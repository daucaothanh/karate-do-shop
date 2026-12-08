<?php

// Model quyền hạn trong hệ thống quản trị.
// Một quyền có thể được cấp cho nhiều vai trò thông qua bảng role_permissions.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuyenHan extends Model
{
    use HasFactory;
    
    protected $table = 'permissions';

    protected $fillable = ['name'];

     public function roles()
    {
        return $this->belongsToMany(VaiTro::class, 'role_permissions', 'permission_id', 'role_id');
    }
}
