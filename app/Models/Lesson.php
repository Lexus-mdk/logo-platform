<?php

namespace App\Models;

use App\Enums\LessonStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_id',
        'teacher_id',
        'schedule_template_id',
        'date',
        'start_time',
        'end_time',
        'status',
        'cancel_reason',
    ];

    protected $casts = [
        'date' => 'date',
        'status' => LessonStatus::class,
    ];

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function scheduleTemplate(): BelongsTo
    {
        return $this->belongsTo(ScheduleTemplate::class);
    }
}
