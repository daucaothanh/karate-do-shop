<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\DieuKhien;
use App\Models\MucGioHang;
use App\Models\SanPham;
use Illuminate\Http\Request;

class GioHangController extends DieuKhien
{
    public function index(Request $request)
    {
        $items = $this->validCartItems($request->user());
        $total = $items->sum(fn ($item) => $item->quantity * ($item->product->price ?? 0));

        return view('clients.pages.gio_hang', compact('items', 'total'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
            'color' => 'nullable|string|max:100',
            'size' => 'nullable|string|max:100',
        ], [
            'product_id.required' => 'Vui lòng chọn sản phẩm.',
            'product_id.exists' => 'Sản phẩm đã chọn không tồn tại.',
            'quantity.required' => 'Vui lòng nhập số lượng.',
            'quantity.integer' => 'Số lượng phải là số nguyên.',
            'quantity.min' => 'Số lượng phải lớn hơn 0.',
            'color.max' => 'Màu sắc không được vượt quá 100 ký tự.',
            'size.max' => 'Kích thước không được vượt quá 100 ký tự.',
        ]);
        $product = SanPham::findOrFail($data['product_id']);

        if ($product->stockForSize($data['size'] ?? null) < $data['quantity']) {
            return back()->withErrors(['quantity' => 'Số lượng sản phẩm trong kho không đủ.']);
        }

        if (!$request->user()) {
            $cart = $request->session()->get('pending_cart', []);
            $key = sha1(json_encode([
                $product->id,
                $data['color'] ?? null,
                $data['size'] ?? null,
            ]));
            $existingQuantity = $cart[$key]['quantity'] ?? 0;
            $requestedQuantity = $existingQuantity + $data['quantity'];

            if ($product->stockForSize($data['size'] ?? null) < $requestedQuantity) {
                return back()->withErrors(['quantity' => 'Số lượng sản phẩm trong kho không đủ.']);
            }

            $cart[$key] = [
                'product_id' => $product->id,
                'quantity' => $requestedQuantity,
                'color' => $data['color'] ?? null,
                'size' => $data['size'] ?? null,
            ];
            $request->session()->put('pending_cart', $cart);
            if ($request->filled('buy_now')) {
                $request->session()->put('pending_buy_now', true);
            }

            $message = 'Vui lòng đăng ký tài khoản để lưu sản phẩm vào giỏ hàng.';
            $request->session()->flash('info', $message);

            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'message' => $message,
                    'redirect' => route('register'),
                ], 401);
            }

            return redirect()->route('register');
        }

        $item = MucGioHang::firstOrNew([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
            'color' => $data['color'] ?? null,
            'size' => $data['size'] ?? null,
        ]);
        $item->quantity = ($item->quantity ?? 0) + $data['quantity'];
        $item->save();

        if ($request->filled('buy_now')) {
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json(array_merge([
                    'success' => true,
                    'message' => 'Đã thêm ' . $product->name . ' vào giỏ hàng.',
                    'redirect' => route('checkout.create'),
                ], $this->cartSummary($request->user())));
            }

            return redirect()->route('checkout.create');
        }

        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json(array_merge([
                'success' => true,
                'message' => 'Đã thêm ' . $product->name . ' vào giỏ hàng.',
            ], $this->cartSummary($request->user())));
        }

        return back()->with('success', 'Đã thêm ' . $product->name . ' vào giỏ hàng.');
    }

    private function validCartItems($user)
    {
        $items = $user->cartItems()->with(['product.images'])->get();
        $invalidIds = $items->filter(fn ($item) => ! $item->product || $item->quantity <= 0)->pluck('id');

        if ($invalidIds->isNotEmpty()) {
            MucGioHang::whereIn('id', $invalidIds)->delete();
        }

        return $items->filter(fn ($item) => $item->product && $item->quantity > 0)->values();
    }

    private function cartSummary($user): array
    {
        $items = $this->validCartItems($user);

        return [
            'cart_count' => $items->sum('quantity'),
            'cart_subtotal' => $items->sum(fn ($item) => $item->quantity * ($item->product->price ?? 0)),
            'cart_url' => route('cart.index'),
            'checkout_url' => route('checkout.create'),
            'products_url' => route('products.index'),
            'cart_items' => $items->map(function ($item) {
                $image = $item->product->image
                    ?: ($item->product->images->first()->image ?? 'assets/clients/img/karate/vo-phuc-rikaido.png');

                return [
                    'name' => $item->product->name,
                    'slug' => $item->product->slug,
                    'url' => route('products.show', $item->product->slug),
                    'image' => asset($image),
                    'color' => $item->color,
                    'size' => $item->size,
                    'quantity' => $item->quantity,
                    'price' => $item->product->price,
                ];
            })->values(),
        ];
    }

    public function update(Request $request, MucGioHang $cartItem)
    {
        abort_unless($cartItem->user_id === $request->user()->id, 403);
        $data = $request->validate(['quantity' => 'required|integer|min:1'], [
            'quantity.required' => 'Vui lòng nhập số lượng.',
            'quantity.integer' => 'Số lượng phải là số nguyên.',
            'quantity.min' => 'Số lượng phải lớn hơn 0.',
        ]);

        if ($cartItem->product->stockForSize($cartItem->size) < $data['quantity']) {
            return back()->withErrors(['quantity' => 'Số lượng sản phẩm trong kho không đủ.']);
        }

        $cartItem->update(['quantity' => $data['quantity']]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã cập nhật giỏ hàng.',
                'refresh' => true,
            ]);
        }

        return back()->with('success', 'Đã cập nhật giỏ hàng.');
    }

    public function destroy(Request $request, MucGioHang $cartItem)
    {
        abort_unless($cartItem->user_id === $request->user()->id, 403);
        $cartItem->delete();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Đã xóa sản phẩm khỏi giỏ hàng.',
                'refresh' => true,
            ]);
        }

        return back()->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }
}
