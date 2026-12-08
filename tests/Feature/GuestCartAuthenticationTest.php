<?php

namespace Tests\Feature;

use App\Models\DanhMuc;
use App\Models\SanPham;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuestCartAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private $product;

    protected function setUp(): void
    {
        parent::setUp();

        $category = DanhMuc::create([
            'name' => 'Karate',
            'slug' => 'karate',
        ]);
        $this->product = SanPham::create([
            'name' => 'Vo phuc Karate',
            'slug' => 'vo-phuc-karate',
            'category_id' => $category->id,
            'price' => 100000,
            'stock' => 5,
            'unit' => 'bo',
        ]);
    }

    public function test_guest_addition_redirects_to_registration_and_keeps_cart_in_session()
    {
        $message = 'Vui lòng đăng ký tài khoản để lưu sản phẩm vào giỏ hàng.';

        $this->postJson(route('cart.store'), [
            'product_id' => $this->product->id,
            'quantity' => 2,
            'color' => 'Đỏ',
            'size' => 'M',
        ])
            ->assertUnauthorized()
            ->assertJson([
                'message' => $message,
                'redirect' => route('register'),
            ])
            ->assertSessionHas('pending_cart', function ($cart) {
                $item = array_values($cart)[0];

                return $item['product_id'] === $this->product->id
                    && $item['quantity'] === 2
                    && $item['color'] === 'Đỏ'
                    && $item['size'] === 'M';
            });

        $this->post(route('register'), [
            'name' => 'Test Customer',
            'email' => 'customer@gmail.com',
            'password' => 'secret123',
            'confirmpassword' => 'secret123',
            'checkbox1' => '1',
            'checkbox2' => '1',
        ])->assertRedirect(route('cart.index'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('cart_items', [
            'user_id' => auth()->id(),
            'product_id' => $this->product->id,
            'quantity' => 2,
            'color' => 'Đỏ',
            'size' => 'M',
        ]);
        $this->assertNull(session('pending_cart'));
    }

    public function test_guest_cart_form_redirects_to_registration()
    {
        $this->from(route('products.show', $this->product->slug))
            ->post(route('cart.store'), [
                'product_id' => $this->product->id,
                'quantity' => 1,
            ])
            ->assertRedirect(route('register'))
            ->assertSessionHas('info')
            ->assertSessionHas('pending_cart');
    }
}
