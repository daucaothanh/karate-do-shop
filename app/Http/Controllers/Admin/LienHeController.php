<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\DieuKhien;
use App\Models\LienHe;
use Illuminate\Http\Request;

class LienHeController extends DieuKhien
{
    /**
     * Danh sách tin nhắn liên hệ & tư vấn
     */
    public function index(Request $request)
    {
        $query = LienHe::query();

        if ($request->filled('status')) {
            if ($request->status === 'replied') {
                $query->where('is_replied', true);
            } elseif ($request->status === 'unreplied') {
                $query->where('is_replied', false);
            }
        }

        if ($request->filled('keyword')) {
            $keyword = trim($request->keyword);
            $query->where(function ($q) use ($keyword) {
                $q->where('full_name', 'like', "%{$keyword}%")
                  ->orWhere('email', 'like', "%{$keyword}%")
                  ->orWhere('phone_number', 'like', "%{$keyword}%")
                  ->orWhere('message', 'like', "%{$keyword}%");
            });
        }

        $contacts = $query->latest()->paginate(10);
        $contacts->appends($request->query());

        return view('admin.contacts.danh_sach', compact('contacts'));
    }

    /**
     * Đánh dấu đã phản hồi / chưa phản hồi
     */
    public function toggleReplied(LienHe $contact)
    {
        $contact->is_replied = !$contact->is_replied;
        $contact->save();

        $statusText = $contact->is_replied ? 'Đã đánh dấu là ĐÃ PHẢN HỒI' : 'Đã đánh dấu là CHƯA PHẢN HỒI';

        return back()->with('success', $statusText . ' cho yêu cầu của ' . $contact->full_name);
    }

    /**
     * Xóa tin nhắn liên hệ
     */
    public function destroy(LienHe $contact)
    {
        $contact->delete();

        return redirect()->route('admin.contacts.index')
            ->with('success', 'Đã xóa tin nhắn liên hệ thành công.');
    }
}
