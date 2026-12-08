<?php

// Model dòng sản phẩm trong giỏ hàng của người dùng.
// Lưu sản phẩm, số lượng, màu và kích thước đã chọn.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MucGioHang extends Model
{
    use HasFactory;
    
    protected $table = 'cart_items';

    protected $fillable = [
        'user_id',
        'product_id',
        'quantity',
        'color',
        'size'
    ];

    public function user()
    {
        return $this->belongsTo(NguoiDung::class, 'user_id');
    }

    public function product()
    {
        return $this->belongsTo(SanPham::class, 'product_id');
    }

}
