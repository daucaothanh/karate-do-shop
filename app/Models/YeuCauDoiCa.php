<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class YeuCauDoiCa extends Model
{
    use HasFactory;

    protected $table = 'shift_change_requests';

    protected $fillable = [
        'user_id',
        'work_date',
        'current_shift_id',
        'requested_shift_id',
        'reason',
        'status',
        'reviewed_by',
        'admin_note',
        'reviewed_at',
    ];

    protected $casts = [
        'work_date' => 'date',
        'reviewed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(NguoiDung::class, 'user_id');
    }

    public function currentShift()
    {
        return $this->belongsTo(CaLamViec::class, 'current_shift_id');
    }

    public function requestedShift()
    {
        return $this->belongsTo(CaLamViec::class, 'requested_shift_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(NguoiDung::class, 'reviewed_by');
    }
}
