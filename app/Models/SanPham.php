<?php

// Model sản phẩm võ thuật: tên, giá, tồn kho, danh mục, màu và kích thước.
// Đây là model trung tâm của chức năng bán hàng.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SanPham extends Model
{
    use HasFactory;

    private const LETTER_SIZE_BY_NUMBER = [
        '0' => 'M',
        '1' => 'M',
        '2' => 'M',
        '3' => 'L',
        '4' => 'L',
        '5' => 'XL',
        '6' => '2XL',
        '7' => '2XL',
    ];

    protected $table = 'products';

    protected $fillable = [
        'name',
        'slug',
        'category_id',
        'description',
        'price',
        'stock',
        'initial_stock',
        'status',
        'unit',
        'colors',
        'sizes',
        'size_stocks'
    ];

    protected $casts = [
        'size_stocks' => 'array',
        'initial_stock' => 'integer',
        'stock' => 'integer',
    ];

    public function stockForSize(?string $size = null): int
    {
        $stockKeys = $this->stockKeysForSize($size);
        if ($stockKeys) {
            return array_sum(array_map(
                fn ($stockKey) => (int) $this->size_stocks[$stockKey],
                $stockKeys
            ));
        }

        return (int) $this->stock;
    }

    public function stockKeyForSize(?string $size): ?string
    {
        return $this->stockKeysForSize($size)[0] ?? null;
    }

    public function stockKeysForSize(?string $size): array
    {
        $stocks = $this->size_stocks;
        if ($size === null || trim($size) === '' || !is_array($stocks)) {
            return [];
        }

        $size = trim($size);
        if (array_key_exists($size, $stocks)) {
            return [$size];
        }

        $letterSize = self::letterSizeFor($size);
        if (!$letterSize) {
            return [];
        }

        if (array_key_exists($letterSize, $stocks)) {
            return [$letterSize];
        }

        $stockKeys = [];
        foreach (self::LETTER_SIZE_BY_NUMBER as $number => $mappedSize) {
            if ($mappedSize !== $letterSize) {
                continue;
            }

            $paddedNumber = str_pad($number, 2, '0', STR_PAD_LEFT);
            foreach ([
                $number,
                $paddedNumber,
                'Size ' . $number,
                'Size ' . $paddedNumber,
                'Số ' . $number,
                'Số ' . $paddedNumber,
            ] as $candidate) {
                if (array_key_exists($candidate, $stocks)) {
                    $stockKeys[] = $candidate;
                    break;
                }
            }
        }

        return $stockKeys;
    }

    public function decreaseStockForSize(?string $size, int $quantity): bool
    {
        $stockKeys = $this->stockKeysForSize($size);
        if (!$stockKeys || $quantity < 1 || $this->stockForSize($size) < $quantity) {
            return false;
        }

        $stocks = $this->size_stocks;
        $remaining = $quantity;
        foreach ($stockKeys as $stockKey) {
            $available = (int) $stocks[$stockKey];
            $decrease = min($available, $remaining);
            $stocks[$stockKey] = $available - $decrease;
            $remaining -= $decrease;

            if ($remaining === 0) {
                break;
            }
        }

        $this->size_stocks = $stocks;
        $this->stock = array_sum($stocks);
        $this->save();

        return true;
    }

    public static function letterSizeFor(?string $size): ?string
    {
        if ($size === null || trim($size) === '') {
            return null;
        }

        $size = trim($size);
        $upperSize = strtoupper($size);
        if (in_array($upperSize, self::LETTER_SIZE_BY_NUMBER, true)) {
            return $upperSize;
        }

        if (preg_match('/^(?:(?:size|số)\s*)?0?([0-7])$/iu', $size, $matches)) {
            return self::LETTER_SIZE_BY_NUMBER[$matches[1]];
        }

        return null;
    }

    public static function customerSizeLabel(?string $size): string
    {
        $letterSize = self::letterSizeFor($size);
        if (!$letterSize || $size === null) {
            return $size ?? '';
        }

        if (preg_match('/^(?:(?:size|số)\s*)?0?([0-7])$/iu', trim($size), $matches)) {
            return $letterSize . ' (Size ' . (int) $matches[1] . ')';
        }

        return $letterSize;
    }

    public function category()
    {
        return $this->belongsTo(DanhMuc::class, 'category_id');
    }

    public function images()
    {
        return $this->hasMany(HinhAnhSanPham::class, 'product_id');
    }

    public function reviews()
    {
        return $this->hasMany(DanhGia::class, 'product_id');
    }

    public function orderItems()
    {
        return $this->hasMany(ChiTietDonHang::class, 'product_id');
    }

    public function primaryImage()
    {
        return $this->hasOne(HinhAnhSanPham::class, 'product_id')->oldestOfMany();
    }
}
