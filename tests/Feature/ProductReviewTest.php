<?php

namespace Tests\Feature;

use App\Models\DanhMuc;
use App\Models\NguoiDung;
use App\Models\SanPham;
use App\Models\VaiTro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_customer_can_submit_a_product_review()
    {
        [$user, $product] = $this->createCustomerAndProduct();

        $this->actingAs($user)
            ->post(route('products.reviews.store', $product->slug), [
                'rating' => 5,
                'comment' => 'Sản phẩm tốt.',
            ])
            ->assertRedirect(route('products.show', $product->slug))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', [
            'user_id' => $user->id,
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => 'Sản phẩm tốt.',
        ]);

        $this->get(route('products.show', $product->slug))
            ->assertOk()
            ->assertSee('5.0 sao từ 1 đánh giá')
            ->assertSee('Sản phẩm tốt.');
    }

    public function test_product_review_requires_a_rating_from_one_to_five()
    {
        [$user, $product] = $this->createCustomerAndProduct();

        $this->actingAs($user)
            ->from(route('products.show', $product->slug))
            ->post(route('products.reviews.store', $product->slug), [
                'rating' => 6,
                'comment' => 'Invalid rating.',
            ])
            ->assertRedirect(route('products.show', $product->slug))
            ->assertSessionHasErrors('rating');

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_guest_cannot_submit_a_product_review()
    {
        [, $product] = $this->createCustomerAndProduct();

        $this->post(route('products.reviews.store', $product->slug), [
            'rating' => 5,
            'comment' => 'Review.',
        ])->assertRedirect(route('login'));

        $this->assertDatabaseCount('reviews', 0);
    }

    private function createCustomerAndProduct(): array
    {
        $role = VaiTro::create(['name' => 'customer']);
        $user = NguoiDung::create([
            'name' => 'Test Customer',
            'email' => 'customer@example.com',
            'password' => bcrypt('password'),
            'status' => 'active',
            'role_id' => $role->id,
        ]);

        $category = DanhMuc::create([
            'name' => 'Karate',
            'slug' => 'karate',
        ]);
        $product = SanPham::create([
            'name' => 'Giáp tập',
            'slug' => 'giap-tap',
            'category_id' => $category->id,
            'price' => 100000,
            'stock' => 10,
            'status' => 'in_stock',
            'unit' => 'bộ',
        ]);

        return [$user, $product];
    }
}
