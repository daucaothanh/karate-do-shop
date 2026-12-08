<?php

// Model hình ảnh sản phẩm, mỗi sản phẩm có thể có nhiều hình ảnh.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HinhAnhSanPham extends Model
{
    use HasFactory;
    
    protected $table = 'product_images';

    protected $fillable = [
        'product_id',
        'image'
    ];

    public function product()
    {
        return $this->belongsTo(SanPham::class, 'product_id');
    }
}
