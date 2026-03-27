<?php

namespace App\Jobs;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Notifications\LessonReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendLessonReminders implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $lessons = Lesson::with(['child.parent', 'teacher'])
            ->where('status', LessonStatus::Scheduled)
            ->where('date', now()->addDay()->toDateString())
            ->get();

        foreach ($lessons as $lesson) {
            $parent = $lesson->child->parent;

            if (! $parent?->telegram_chat_id) {
                continue;
            }

            $parent->notify(new LessonReminder($lesson));

            Log::info("Lesson reminder sent", ['lesson_id' => $lesson->id, 'parent_id' => $parent->id]);
        }
    }
}
