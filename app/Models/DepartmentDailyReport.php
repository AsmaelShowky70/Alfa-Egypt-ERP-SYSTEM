<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DepartmentDailyReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'department_key',
        'department_name',
        'report_date',
        'summary',
        'issues',
        'submitted_at',
        'is_reviewed',
    ];

    protected $casts = [
        'report_date' => 'date',
        'submitted_at' => 'datetime',
        'is_reviewed' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
