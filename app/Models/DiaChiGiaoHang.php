<?php

// Model địa chỉ nhận hàng của người dùng.
// Một người dùng có thể lưu nhiều địa chỉ giao hàng.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiaChiGiaoHang extends Model
{
    use HasFactory;
    
    protected $table = 'shipping_addresses';

   protected $fillable = [
        'user_id',
        'fullname',
        'phone',
        'address',
        'city',
        'default'
    ];

    public function user()
    {
        return $this->belongsTo(NguoiDung::class, 'user_id');
    }

    
}
