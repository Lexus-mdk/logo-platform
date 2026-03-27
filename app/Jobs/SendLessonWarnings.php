<?php

namespace App\Jobs;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Notifications\LessonFinalWarning;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendLessonWarnings implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $now = now();
        $from = $now->copy()->addHours(2);
        $to = $now->copy()->addHours(3);

        $lessons = Lesson::with(['child.parent', 'teacher'])
            ->where('status', LessonStatus::Scheduled)
            ->where('date', $now->toDateString())
            ->get()
            ->filter(function (Lesson $lesson) use ($from, $to) {
                $lessonStart = Carbon::parse($lesson->date->toDateString() . ' ' . $lesson->start_time);
                return $lessonStart->between($from, $to);
            });

        foreach ($lessons as $lesson) {
            $parent = $lesson->child->parent;

            if (! $parent?->telegram_chat_id) {
                continue;
            }

            $parent->notify(new LessonFinalWarning($lesson));

            Log::info("Lesson warning sent", ['lesson_id' => $lesson->id, 'parent_id' => $parent->id]);
        }
    }
}
