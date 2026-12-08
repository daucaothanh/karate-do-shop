<?php

namespace Tests\Feature;

use App\Models\DanhMuc;
use App\Models\SanPham;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSizeLabelTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_shows_letter_sizes_and_the_matching_stock_for_numbered_sizes()
    {
        $category = DanhMuc::create([
            'name' => 'Karate',
            'slug' => 'karate',
        ]);
        $product = SanPham::create([
            'name' => 'Vo phuc Karate',
            'slug' => 'vo-phuc-karate',
            'category_id' => $category->id,
            'price' => 250000,
            'stock' => 44,
            'status' => 'in_stock',
            'unit' => 'bo',
            'sizes' => '0, 1, 2, 3, 4, 5, 6, 7',
            'size_stocks' => [
                '0' => 2,
                '1' => 3,
                '2' => 4,
                '3' => 5,
                '4' => 6,
                '5' => 7,
                '6' => 8,
                '7' => 9,
            ],
        ]);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('data-size="M"', false)
            ->assertSee('data-stock="9"', false)
            ->assertSee('data-size="L"', false)
            ->assertSee('data-stock="11"', false)
            ->assertSee('data-size="XL"', false)
            ->assertSee('data-stock="7"', false)
            ->assertSee('data-size="2XL"', false)
            ->assertSee('data-stock="17"', false)
            ->assertDontSee('data-size="S"', false);

        $this->assertSame([0, 1, 2], $product->stockKeysForSize('M'));
        $this->assertSame(9, $product->stockForSize('M'));
        $this->assertSame([6, 7], $product->stockKeysForSize('2XL'));

        $this->assertTrue($product->decreaseStockForSize('M', 8));
        $this->assertSame(1, $product->fresh()->stockForSize('M'));
    }
}
