<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Leave extends Model
{
    use HasFactory;

    public const PRE_ENTRY_TYPES = [
        'izin' => 'Izin',
        'sakit' => 'Sakit',
        'cuti' => 'Cuti',
        'masuk_terlambat' => 'Masuk Terlambat',
    ];

    public const POST_ENTRY_TYPES = [
        'pulang_duluan' => 'Pulang Duluan',
    ];

    public const TYPES = self::PRE_ENTRY_TYPES + self::POST_ENTRY_TYPES;

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    protected $fillable = [
        'user_id',
        'type',
        'start_date',
        'end_date',
        'reason',
        'status',
        'attachment',
    ];

    public static function availableTypes(bool $hasCheckedInToday): array
    {
        return $hasCheckedInToday ? self::POST_ENTRY_TYPES : self::PRE_ENTRY_TYPES;
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst(str_replace('_', ' ', (string) $this->type));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
