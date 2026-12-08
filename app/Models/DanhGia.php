<?php

// Model đánh giá sản phẩm do người dùng gửi, gồm số sao và nội dung nhận xét.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DanhGia extends Model
{
    use HasFactory;
    
    protected $table = 'reviews';

    protected $fillable = [ 'user_id', 'product_id', 'rating', 'comment'];

    public function product()
    {
        return $this->belongsTo(SanPham::class, 'product_id');
    }

    public function user()
    {
        return $this->belongsTo(NguoiDung::class, 'user_id');
    }
}
