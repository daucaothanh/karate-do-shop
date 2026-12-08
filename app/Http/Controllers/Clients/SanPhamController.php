<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\DieuKhien;
use App\Models\DanhMuc;
use App\Models\SanPham;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SanPhamController extends DieuKhien
{
    public function index(Request $request)
    {
        $products = SanPham::with(['category', 'images'])
            ->when($request->boolean('new'), function ($query) {
                $now = now();
                $query->whereBetween('created_at', [$now->copy()->subDays(7), $now]);
            })
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where('name', 'like', '%' . $request->input('q') . '%');
            })
            ->when($request->filled('category'), function ($query) use ($request) {
                $query->whereHas('category', fn ($category) => $category->where('slug', $request->input('category')));
            })
            ->where('status', '!=', 'out_of_stock')
            ->latest()
            ->paginate(12)
            ->appends($request->query());

        return view('clients.pages.danh_sach_san_pham', [
            'products' => $products,
            'categories' => DanhMuc::withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function show(SanPham $product)
    {
        abort_if($product->status === 'out_of_stock', 404);

        $product->load(['category', 'images', 'reviews.user']);

        return view('clients.pages.chi_tiet_san_pham', compact('product'));
    }

    public function storeReview(Request $request, SanPham $product)
    {
        $validated = $request->validate([
            'rating' => ['required', 'integer', Rule::in([1, 2, 3, 4, 5])],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $request->user()->reviews()->create([
            'product_id' => $product->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return redirect()->route('products.show', $product->slug)
            ->with('success', 'Cảm ơn bạn đã gửi đánh giá sản phẩm.');
    }
}
