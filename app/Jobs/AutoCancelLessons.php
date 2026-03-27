<?php

namespace App\Jobs;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Notifications\LessonAutoCancelled;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class AutoCancelLessons implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $now = now();
        $cutoff = $now->copy()->addHour();

        $lessons = Lesson::with(['child.parent', 'teacher'])
            ->where('status', LessonStatus::Scheduled)
            ->where('date', $now->toDateString())
            ->get()
            ->filter(function (Lesson $lesson) use ($cutoff) {
                $lessonStart = Carbon::parse($lesson->date->toDateString() . ' ' . $lesson->start_time);
                return $lessonStart->lte($cutoff);
            });

        foreach ($lessons as $lesson) {
            $lesson->update([
                'status' => LessonStatus::Cancelled,
                'cancel_reason' => 'Автоотмена: нет подтверждения от родителя',
            ]);

            $parent = $lesson->child->parent;
            $teacher = $lesson->teacher;

            if ($parent?->telegram_chat_id) {
                $parent->notify(new LessonAutoCancelled($lesson));
            }

            if ($teacher?->telegram_chat_id) {
                $teacher->notify(new LessonAutoCancelled($lesson));
            }

            Log::info("Lesson auto-cancelled", ['lesson_id' => $lesson->id]);
        }
    }
}
