<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'building_id',
        'event_date',
        'duration_days',
        'event_name',
        'event_description',
        'category',
        'start_time',
        'end_time',
        'total_price',
        'status',
        'document',
    ];

    protected $casts = [
        'event_date' => 'date',
        'total_price' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function building()
    {
        return $this->belongsTo(Building::class);
    }

    public function payment()
    {
        return $this->hasOne(Payment::class);
    }

    public function scopeApprovedOnDate($query, $date)
    {
        return $query->whereDate('event_date', $date)
                     ->where('status', 'approved');
    }
}