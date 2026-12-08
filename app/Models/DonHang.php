<?php

// Model đơn hàng: lưu khách hàng, tổng tiền, trạng thái, địa chỉ và nhân viên xử lý.
// Quan hệ với sản phẩm thông qua ChiTietDonHang và với ThanhToan để lưu thanh toán.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DonHang extends Model
{
    use HasFactory;

    protected $table = 'orders';

    protected $fillable = [
        'user_id',
        'total_price',
        'status',
        'shipping_address_id',
        'handled_by',
        'shift_id',
        'shift_name',
        'confirmed_at',
        'return_reason',
        'return_damage_photo',
        'refund_qr_image',
        'return_requested_at',
        'customer_received_at',
        'refund_proof_image',
        'refund_amount',
        'refunded_at',
        'return_reported_at',
        'return_reported_by',
    ];

    protected $casts = [
        'confirmed_at' => 'datetime',
        'return_requested_at' => 'datetime',
        'customer_received_at' => 'datetime',
        'refund_amount' => 'decimal:2',
        'refunded_at' => 'datetime',
        'return_reported_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(NguoiDung::class, 'user_id');
    }

    public function handledByStaff()
    {
        return $this->belongsTo(NguoiDung::class, 'handled_by');
    }

    public function returnReportedBy()
    {
        return $this->belongsTo(NguoiDung::class, 'return_reported_by');
    }

    public function shift()
    {
        return $this->belongsTo(CaLamViec::class, 'shift_id');
    }

    public function orderItems()
    {
        return $this->hasMany(ChiTietDonHang::class, 'order_id');
    }

    public function shippingAddress()
    {
        return $this->belongsTo(DiaChiGiaoHang::class, 'shipping_address_id');
    }

    public function payment()
    {
        return $this->hasOne(ThanhToan::class, 'order_id');
    }

    public function orderStatusHistories()
    {
        return $this->hasMany(LichSuTrangThaiDonHang::class, 'order_id');
    }
}
