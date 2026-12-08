<?php

// Model bảng trung gian nối vai trò với quyền hạn.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class QuyenVaiTro extends Model
{
    use HasFactory;
    
    protected $table = 'role_permissions';

    protected $fillable = ['role_id', 'permission_id'];

    public function role()
    {
        return $this->belongsTo(VaiTro::class, 'role_id');
    }
    
    public function permission()
    {
        return $this->belongsTo(QuyenHan::class, 'permission_id');
    }
}
