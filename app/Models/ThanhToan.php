<?php

// Model thanh toán của đơn hàng: phương thức, số tiền, mã giao dịch và trạng thái.

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ThanhToan extends Model
{
    use HasFactory;
    
    protected $table = 'payments';

    protected $fillable = [
        'order_id',
        'payment_method',
        'transaction_id',
        'payment_proof',
        'verification_message',
        'transfer_reference',
        'amount',
        'status',
        'paid_at',
        'transfer_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
        'transfer_at' => 'datetime',
    ];


    public function order()
    {
        return $this->belongsTo(DonHang::class, 'order_id');
    }
}
