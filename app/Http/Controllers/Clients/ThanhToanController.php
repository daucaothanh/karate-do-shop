<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\DieuKhien;
use App\Models\DonHang;
use App\Models\LichSuTrangThaiDonHang;
use App\Models\ThanhToan;
use App\Services\PaymentProofVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ThanhToanController extends DieuKhien
{
    public function create(Request $request)
    {
        $items = $request->user()->cartItems()->with('product')->get();
        if ($items->isEmpty()) {
            return redirect()->route('products.index')->with('error', 'Giỏ hàng của bạn đang trống.');
        }
        $total = $items->sum(fn ($item) => $item->quantity * $item->product->price);
        $finalOrderTotal = $total >= 500000 ? $total : $total + 30000;
        $transferReference = $this->generateTransferReference((int) $finalOrderTotal);

        return view('clients.pages.thanh_toan', compact('items', 'total', 'transferReference'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'fullname' => 'required|string|max:255',
            'phone' => 'required|string|max:30',
            'address' => 'required|string|max:255',
            'city' => 'required|string|max:100',
            'payment_method' => 'required|in:COD,Banking',
            'transfer_reference' => $request->input('payment_method') === 'Banking'
                ? ['required', 'string', 'regex:/^KARATE \d+ \d{8}$/', 'unique:payments,transfer_reference']
                : ['nullable'],
            'payment_proof' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'transfer_at' => [
                Rule::requiredIf(fn () => $request->input('payment_method') === 'Banking' && $request->hasFile('payment_proof')),
                'nullable',
                'date_format:Y-m-d\TH:i',
            ],
        ], [
            'fullname.required' => 'Vui lòng nhập họ và tên người nhận.',
            'fullname.max' => 'Họ và tên không được vượt quá 255 ký tự.',
            'phone.required' => 'Vui lòng nhập số điện thoại liên hệ.',
            'phone.max' => 'Số điện thoại không được vượt quá 30 ký tự.',
            'transfer_at.required' => 'Vui lòng nhập ngày giờ hiển thị trên biên lai chuyển khoản.',
            'transfer_at.date_format' => 'Ngày giờ chuyển khoản không hợp lệ.',
            'address.required' => 'Vui lòng nhập địa chỉ nhận hàng.',
            'address.max' => 'Địa chỉ không được vượt quá 255 ký tự.',
            'city.required' => 'Vui lòng nhập tỉnh hoặc thành phố.',
            'city.max' => 'Tên tỉnh hoặc thành phố không được vượt quá 100 ký tự.',
        ]);

        [$order, $verification] = DB::transaction(function () use ($request, $data) {
            $address = $request->user()->shippingAddresses()->create($data);
            $items = $request->user()->cartItems()->with('product')->lockForUpdate()->get();
            abort_if($items->isEmpty(), 422, 'Giỏ hàng đang trống.');
            $total = 0;

            foreach ($items as $item) {
                $product = $item->product()->lockForUpdate()->first();
                abort_if(!$product || $product->stockForSize($item->size) < $item->quantity, 422, 'Size ' . ($item->size ?: '') . ' không đủ tồn kho.');
                $total += $product->price * $item->quantity;
            }

            $total += $total < 500000 ? 30000 : 0;
            if ($data['payment_method'] === 'Banking') {
                abort_unless(
                    str_starts_with($data['transfer_reference'], 'KARATE ' . (int) $total . ' '),
                    422,
                    'Mã chuyển khoản không khớp với tổng tiền đơn hàng. Vui lòng tải lại trang thanh toán.'
                );
            }

            $orderShift = \App\Models\CaLamViec::getShiftForOrderAt(now());
            $shiftId = $orderShift?->id;
            $shiftName = $orderShift?->name ?: 'Chưa phân ca';

            $order = DonHang::create([
                'user_id' => $request->user()->id,
                'shipping_address_id' => $address->id,
                'total_price' => $total,
                'status' => 'pending',
                'shift_id' => $shiftId,
                'shift_name' => $shiftName,
            ]);

            \App\Models\LichSuTrangThaiDonHang::create([
                'order_id' => $order->id,
                'status' => 'pending',
                'note' => 'Đơn hàng mới tạo - Chờ nhân viên trực ca kiểm tra và duyệt đơn.',
            ]);

            foreach ($items as $item) {
                $product = $item->product()->lockForUpdate()->first();
                $order->orderItems()->create([
                    'product_id' => $product->id,
                    'quantity' => $item->quantity,
                    'price' => $product->price,
                    'color' => $item->color,
                    'size' => $item->size,
                ]);
                if (!$product->decreaseStockForSize($item->size, $item->quantity)) {
                    $product->decrement('stock', $item->quantity);
                }
            }

            $paymentProof = $request->hasFile('payment_proof')
                ? $request->file('payment_proof')->store('payment-proofs', 'public')
                : null;
            $verification = null;
            if ($paymentProof && $data['payment_method'] === 'Banking') {
                $verification = app(PaymentProofVerifier::class)->verify(
                    $request->file('payment_proof')->getRealPath(),
                    (int) $total,
                    $data['transfer_reference']
                );
            }
            $paymentStatus = $verification && $verification['status'] === 'verified'
                ? 'completed'
                : ($verification && $verification['status'] === 'rejected' ? 'failed' : 'pending');

            $order->payment()->create([
                'payment_method' => $data['payment_method'] === 'Banking'
                    ? 'Chuyển khoản VietQR (MBBank)'
                    : 'COD (Thanh toán khi nhận hàng)',
                'status' => $paymentStatus,
                'amount' => $total,
                'transaction_id' => null,
                'payment_proof' => $paymentProof,
                'verification_message' => $verification['message'] ?? null,
                'transfer_reference' => $data['payment_method'] === 'Banking'
                    ? $data['transfer_reference']
                    : null,
                'paid_at' => $paymentStatus === 'completed' ? now() : null,
                'transfer_at' => !empty($data['transfer_at'])
                    ? Carbon::createFromFormat('Y-m-d\TH:i', $data['transfer_at'])->toDateTimeString()
                    : ($verification['transfer_at'] ?? null),
            ]);

            if ($paymentStatus === 'completed' && $verification['status'] === 'verified') {
                $this->autoApproveOrder($order);

                \App\Models\ThongBao::create([
                    'user_id' => $request->user()->id,
                    'type' => 'payment_confirmed',
                    'message' => "Thanh toán đơn hàng #{$order->id} đã được xác nhận và đơn hàng tự động duyệt thành công, đang chuẩn bị hàng.",
                    'link' => route('orders.show', $order->id),
                    'is_read' => 0,
                ]);

            }

            if ($verification) {
                \App\Models\LichSuTrangThaiDonHang::create([
                    'order_id' => $order->id,
                    'status' => $order->status,
                    'note' => $verification['message'],
                ]);
            }

            $request->user()->cartItems()->delete();
            return [$order, $verification];
        });

        $redirect = redirect()->route('orders.show', $order);
        if ($verification && $verification['status'] === 'rejected') {
            return $redirect->with('error', $verification['message']);
        }

        if ($verification && $verification['status'] === 'unavailable') {
            return $redirect->with('error', $verification['message']);
        }

        return $redirect->with('success', $verification
            ? 'Thanh toán đã được xác nhận và đơn hàng được tự động duyệt thành công.'
            : 'Đặt hàng thành công.');
    }

    private function autoApproveOrder(DonHang $order): bool
    {
        if ($order->status !== 'pending') {
            return false;
        }

        $order->update([
            'status' => 'processing',
            'confirmed_at' => now(),
        ]);

        \App\Models\LichSuTrangThaiDonHang::create([
            'order_id' => $order->id,
            'status' => 'processing',
            'note' => 'Hệ thống tự động duyệt đơn sau khi đối chiếu ảnh chuyển khoản khớp số tiền và nội dung.',
        ]);

        if ($order->user_id) {
            \App\Models\ThongBao::create([
                'user_id' => $order->user_id,
                'type' => 'order_status',
                'message' => "Đơn hàng #{$order->id} đã được hệ thống tự động duyệt sau khi xác nhận thanh toán.",
                'link' => route('orders.show', $order->id),
                'is_read' => 0,
            ]);
        }

        return true;
    }

    private function generateTransferReference(int $amount): string
    {
        do {
            $reference = sprintf('KARATE %d %08d', $amount, random_int(0, 99999999));
        } while (DB::table('payments')->where('transfer_reference', $reference)->exists());

        return $reference;
    }

    private function recheckPendingPaymentProof(DonHang $order): void
    {
        $payment = $order->payment;
        if (
            !$payment
            || $payment->status !== 'pending'
            || !$payment->payment_proof
            || (!str_contains($payment->payment_method, 'VietQR') && !str_contains($payment->payment_method, 'Banking'))
        ) {
            return;
        }

        $disk = Storage::disk('public');
        if (!$disk->exists($payment->payment_proof)) {
            $message = 'Không tìm thấy ảnh biên lai trên hệ thống. Vui lòng gửi lại ảnh chuyển khoản.';
            $payment->update(['verification_message' => $message]);

            return;
        }

        $verification = app(PaymentProofVerifier::class)->verify(
            $disk->path($payment->payment_proof),
            (int) $payment->amount,
            $this->expectedTransferReferences($payment, $order)
        );

        if ($verification['status'] === 'unavailable') {
            $payment->update(['verification_message' => $verification['message']]);

            return;
        }

        DB::transaction(function () use ($order, $verification) {
            $lockedOrder = DonHang::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $lockedPayment = $lockedOrder->payment()->lockForUpdate()->firstOrFail();
            if ($lockedPayment->status !== 'pending') {
                return;
            }

            $isVerified = $verification['status'] === 'verified';
            $lockedPayment->update([
                'status' => $isVerified ? 'completed' : 'failed',
                'paid_at' => $isVerified ? now() : null,
                'transfer_at' => $lockedPayment->transfer_at ?: ($verification['transfer_at'] ?? null),
                'verification_message' => $verification['message'],
            ]);

            if ($isVerified) {
                $this->autoApproveOrder($lockedOrder);

                if ($lockedOrder->user_id) {
                    \App\Models\ThongBao::create([
                        'user_id' => $lockedOrder->user_id,
                        'type' => 'payment_confirmed',
                        'message' => "Thanh toán đơn hàng #{$lockedOrder->id} đã được đối chiếu chính xác và đơn hàng được tự động duyệt.",
                        'link' => route('orders.show', $lockedOrder->id),
                        'is_read' => 0,
                    ]);
                }
            }

            \App\Models\LichSuTrangThaiDonHang::create([
                'order_id' => $lockedOrder->id,
                'status' => $lockedOrder->status,
                'note' => $verification['message'],
            ]);
        });
    }

    private function expectedTransferReferences(ThanhToan $payment, DonHang $order): array
    {
        if ($payment->transfer_reference) {
            return [$payment->transfer_reference];
        }

        return [
            'KARATE ' . (int) $payment->amount,
            'KARATE DH' . $order->id,
        ];
    }

    public function show(Request $request, DonHang $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        $order->load('payment');
        $this->recheckPendingPaymentProof($order);

        \App\Models\ThongBao::where('user_id', $request->user()->id)
            ->where('is_read', 0)
            ->where(function ($query) use ($order) {
                $orderLink = route('orders.show', $order->id);
                $query->where('link', $orderLink)
                    ->orWhere('link', 'like', '%/orders/' . $order->id . '%');
            })
            ->update(['is_read' => 1]);

        $order->load(['orderItems.product', 'shippingAddress', 'payment']);
        return view('clients.pages.chi_tiet_don_hang', compact('order'));
    }

    public function confirmPayment(Request $request, DonHang $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_if($order->status === 'cancelled', 422, 'Không thể gửi ảnh thanh toán cho đơn hàng đã hủy.');
        abort_if(
            $order->payment && $order->payment->status === 'completed',
            422,
            'Thanh toán cho đơn hàng này đã được xác nhận.'
        );

        $validated = $request->validate([
            'transaction_id' => 'nullable|required_without:payment_proof|string|max:100',
            'payment_proof' => 'nullable|required_without:transaction_id|image|mimes:jpg,jpeg,png,webp|max:5120',
            'note' => 'nullable|string|max:255',
            'transfer_at' => [
                Rule::requiredIf(fn () => $request->hasFile('payment_proof')
                    && $order->payment
                    && (str_contains($order->payment->payment_method, 'VietQR')
                        || str_contains($order->payment->payment_method, 'Banking'))),
                'nullable',
                'date_format:Y-m-d\TH:i',
            ],
        ], [
            'transaction_id.required_without' => 'Vui lòng nhập mã giao dịch hoặc tải ảnh thanh toán.',
            'payment_proof.required_without' => 'Vui lòng tải ảnh thanh toán hoặc nhập mã giao dịch.',
            'transfer_at.required' => 'Vui lòng nhập ngày giờ hiển thị trên biên lai chuyển khoản.',
            'transfer_at.date_format' => 'Ngày giờ chuyển khoản không hợp lệ.',
        ]);

        $verification = null;
        if ($order->payment) {
            $paymentProofUploaded = $request->hasFile('payment_proof');
            $wasPaid = $order->payment->status === 'completed';
            $updates = ['transaction_id' => $validated['transaction_id'] ?? $order->payment->transaction_id];

            if ($paymentProofUploaded) {
                $isBankTransfer = str_contains($order->payment->payment_method, 'VietQR')
                    || str_contains($order->payment->payment_method, 'Banking');
                if ($isBankTransfer) {
                    $verification = app(PaymentProofVerifier::class)->verify(
                        $request->file('payment_proof')->getRealPath(),
                        (int) $order->payment->amount,
                        $this->expectedTransferReferences($order->payment, $order)
                    );
                }

                if ($order->payment->payment_proof) {
                    Storage::disk('public')->delete($order->payment->payment_proof);
                }
                $updates['payment_proof'] = $request->file('payment_proof')->store('payment-proofs', 'public');
                $updates['verification_message'] = $verification['message'] ?? null;
                $updates['status'] = !$verification || $verification['status'] === 'unavailable'
                    ? 'pending'
                    : ($verification['status'] === 'rejected' ? 'failed' : 'completed');
                $updates['paid_at'] = $updates['status'] === 'completed'
                    ? ($order->payment->paid_at ?: now())
                    : null;
                $updates['transfer_at'] = !empty($validated['transfer_at'])
                    ? Carbon::createFromFormat('Y-m-d\TH:i', $validated['transfer_at'])->toDateTimeString()
                    : ($verification['transfer_at'] ?? null);
            }

            if (!empty($validated['transfer_at'])) {
                $updates['transfer_at'] = Carbon::createFromFormat('Y-m-d\TH:i', $validated['transfer_at'])->toDateTimeString();
            }

            $order->payment->update($updates);

            $autoApproved = $paymentProofUploaded
                && $verification
                && $verification['status'] === 'verified'
                && $this->autoApproveOrder($order);

            if ($autoApproved) {
                $order->refresh();
            }

            if ($paymentProofUploaded && !$wasPaid && $order->payment->status === 'completed') {
                \App\Models\ThongBao::create([
                    'user_id' => $order->user_id,
                    'type' => 'payment_confirmed',
                    'message' => $autoApproved
                        ? "Thanh toán đơn hàng #{$order->id} đã được xác nhận; đơn hàng được tự động duyệt và đang chuẩn bị hàng."
                        : "Thanh toán đơn hàng #{$order->id} đã được đối chiếu và xác nhận.",
                    'link' => route('orders.show', $order->id),
                    'is_read' => 0,
                ]);
            }

            if ($verification) {
                \App\Models\LichSuTrangThaiDonHang::create([
                    'order_id' => $order->id,
                    'status' => $order->status,
                    'note' => $verification['message'],
                ]);
            }
        }

        \App\Models\LichSuTrangThaiDonHang::create([
            'order_id' => $order->id,
            'status' => $order->status,
            'note' => 'Khách hàng gửi thông tin thanh toán'
                . (!empty($validated['transaction_id']) ? ': ' . $validated['transaction_id'] : '')
                . ($request->hasFile('payment_proof') ? ' (có ảnh xác nhận)' : '')
                . (!empty($validated['note']) ? (' - ' . $validated['note']) : ''),
        ]);

        if ($verification && $verification['status'] === 'rejected') {
            return back()->with('error', $verification['message']);
        }

        if ($verification && $verification['status'] === 'unavailable') {
            return back()->with('error', $verification['message']);
        }

        return back()->with('success', $request->hasFile('payment_proof')
            ? 'Thanh toán đã được xác nhận và đơn hàng được tự động duyệt.'
            : 'Đã gửi thông tin thanh toán. Shop sẽ kiểm tra và xác nhận sớm nhất.');
    }

    public function requestReturn(Request $request, DonHang $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);
        abort_unless($order->status === 'completed', 422, 'Chỉ có thể gửi yêu cầu hoàn hàng sau khi đơn hàng đã giao thành công.');
        abort_if($order->return_requested_at, 422, 'Đơn hàng này đã được gửi yêu cầu hoàn hàng.');

        $validated = $request->validate([
            'return_reason' => ['required', 'string', 'max:2000'],
            'return_damage_photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'refund_qr_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            'return_reason.required' => 'Vui lòng mô tả tình trạng đơn hàng cần hoàn.',
            'return_reason.max' => 'Lý do hoàn hàng không được vượt quá 2000 ký tự.',
            'return_damage_photo.required' => 'Vui lòng gửi ảnh sản phẩm hoặc đơn hàng gặp vấn đề.',
            'return_damage_photo.image' => 'Ảnh tình trạng đơn hàng không hợp lệ.',
            'return_damage_photo.max' => 'Ảnh tình trạng đơn hàng không được vượt quá 5 MB.',
            'refund_qr_image.required' => 'Vui lòng gửi ảnh mã QR nhận tiền hoàn.',
            'refund_qr_image.image' => 'Ảnh mã QR nhận tiền hoàn không hợp lệ.',
            'refund_qr_image.max' => 'Ảnh mã QR không được vượt quá 5 MB.',
        ]);

        DB::transaction(function () use ($order, $validated, $request) {
            $lockedOrder = DonHang::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedOrder->user_id === $request->user()->id, 403);
            abort_unless($lockedOrder->status === 'completed', 422, 'Chỉ có thể gửi yêu cầu hoàn hàng sau khi đơn hàng đã giao thành công.');
            abort_if($lockedOrder->return_requested_at, 422, 'Đơn hàng này đã được gửi yêu cầu hoàn hàng.');

            $lockedOrder->update([
                'return_reason' => $validated['return_reason'],
                'return_damage_photo' => $request->file('return_damage_photo')->store('order-returns', 'public'),
                'refund_qr_image' => $request->file('refund_qr_image')->store('order-returns', 'public'),
                'return_requested_at' => now(),
            ]);

            LichSuTrangThaiDonHang::create([
                'order_id' => $lockedOrder->id,
                'status' => $lockedOrder->status,
                'note' => 'Khách hàng gửi yêu cầu hoàn hàng: ' . $validated['return_reason'],
            ]);

            $this->notifyOrderTeam(
                $lockedOrder,
                'return_request',
                "Khách hàng gửi yêu cầu hoàn hàng cho đơn #{$lockedOrder->id}. Vui lòng kiểm tra lý do và ảnh minh chứng."
            );
        });

        return back()->with('success', 'Yêu cầu hoàn hàng và thông tin nhận tiền đã được gửi đến shop.');
    }

    public function confirmReceived(Request $request, DonHang $order)
    {
        abort_unless($order->user_id === $request->user()->id, 403);

        DB::transaction(function () use ($order, $request) {
            $lockedOrder = DonHang::whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($lockedOrder->user_id === $request->user()->id, 403);
            abort_unless($lockedOrder->status === 'shipping', 422, 'Chỉ có thể xác nhận đã nhận hàng khi đơn đang được giao.');
            abort_if($lockedOrder->customer_received_at, 422, 'Bạn đã xác nhận nhận đơn hàng này.');

            $lockedOrder->update([
                'status' => 'completed',
                'customer_received_at' => now(),
            ]);

            LichSuTrangThaiDonHang::create([
                'order_id' => $lockedOrder->id,
                'status' => 'completed',
                'note' => 'Khách hàng xác nhận đã nhận được sản phẩm.',
            ]);

            $this->notifyOrderTeam(
                $lockedOrder,
                'order_received',
                "Khách hàng xác nhận đã nhận được sản phẩm của đơn #{$lockedOrder->id}."
            );
        });

        return back()->with('success', 'Cảm ơn bạn đã xác nhận nhận được đơn hàng.');
    }

    private function notifyOrderTeam(DonHang $order, string $type, string $message): void
    {
        $adminIds = \App\Models\NguoiDung::whereHas('role', function ($query) {
            $query->where('name', 'admin');
        })->pluck('id');
        $recipientIds = $adminIds;

        if ($order->handled_by) {
            $recipientIds->push($order->handled_by);
        }

        foreach ($recipientIds->unique() as $userId) {
            \App\Models\ThongBao::create([
                'user_id' => $userId,
                'type' => $type,
                'message' => $message,
                'link' => url('/admin/orders/' . $order->id),
                'is_read' => 0,
            ]);
        }
    }
}
