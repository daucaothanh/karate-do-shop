<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\DieuKhien;
use App\Models\SanPham;
use App\Models\DanhSachYeuThich;
use Illuminate\Http\Request;

class DanhSachYeuThichController extends DieuKhien
{
    public function index(Request $request)
    {
        $items = DanhSachYeuThich::where('user_id', $request->user()->id)->with('product')->latest()->get();
        return view('clients.pages.yeu_thich', compact('items'));
    }

    public function store(Request $request, SanPham $product)
    {
        DanhSachYeuThich::firstOrCreate(['user_id' => $request->user()->id, 'product_id' => $product->id]);

        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => 'Đã thêm vào danh sách yêu thích.',
                'wishlist_count' => $request->user()->wishlists()->count(),
            ]);
        }

        return back()->with('success', 'Đã thêm vào danh sách yêu thích.');
    }

    public function destroy(Request $request, SanPham $product)
    {
        DanhSachYeuThich::where('user_id', $request->user()->id)->where('product_id', $product->id)->delete();

        if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
            return response()->json([
                'success' => true,
                'message' => 'Đã xóa khỏi danh sách yêu thích.',
                'refresh' => true,
                'refresh_delay' => 1000,
            ]);
        }

        return back()->with('success', 'Đã xóa khỏi danh sách yêu thích.');
    }
}
