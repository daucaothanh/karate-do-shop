<?php

// Model danh mục sản phẩm, dùng để nhóm các sản phẩm võ thuật.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DanhMuc extends Model
{
    use HasFactory;
    
    protected $table = 'categories';

    protected $fillable = ['name', 'slug', 'description', 'image'];

    public function products()
    {
        return $this->hasMany(SanPham::class, 'category_id');
    }
}
