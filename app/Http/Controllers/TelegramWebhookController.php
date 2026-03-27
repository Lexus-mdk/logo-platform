<?php

namespace App\Http\Controllers;

use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\User;
use App\Notifications\LessonStatusChanged;
use App\Services\TelegramService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class TelegramWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $secret = config('services.telegram.webhook_secret');
        if ($secret && $request->header('X-Telegram-Bot-Api-Secret-Token') !== $secret) {
            abort(403);
        }

        $update = $request->all();

        if (isset($update['message'])) {
            $this->handleMessage($update['message']);
        }

        if (isset($update['callback_query'])) {
            $this->handleCallbackQuery($update['callback_query']);
        }

        return response()->json(['ok' => true]);
    }

    private function handleMessage(array $message): void
    {
        $text = $message['text'] ?? '';
        $chatId = $message['chat']['id'];
        $username = $message['from']['username'] ?? null;

        if (str_starts_with($text, '/start')) {
            $this->handleStart($chatId, $username);
        }
    }

    private function handleStart(int $chatId, ?string $username): void
    {
        $telegram = app(TelegramService::class);

        if (! $username) {
            $telegram->sendMessage($chatId, 'Пожалуйста, установите username в настройках Telegram, чтобы мы могли вас идентифицировать.');
            return;
        }

        $user = User::where('telegram_username', $username)->first();

        if (! $user) {
            $telegram->sendMessage($chatId, "Пользователь с username @{$username} не найден в системе. Обратитесь к администратору.");
            return;
        }

        $user->update(['telegram_chat_id' => $chatId]);

        $telegram->sendMessage($chatId, "Привет, {$user->name}! Ваш аккаунт привязан. Вы будете получать уведомления о занятиях.");
    }

    private function handleCallbackQuery(array $callbackQuery): void
    {
        $telegram = app(TelegramService::class);
        $callbackQueryId = $callbackQuery['id'];
        $data = $callbackQuery['data'] ?? '';
        $chatId = $callbackQuery['from']['id'];

        if (preg_match('/^(confirm|cancel)_lesson_(\d+)$/', $data, $matches)) {
            $action = $matches[1];
            $lessonId = (int) $matches[2];

            $this->handleLessonAction($telegram, $callbackQueryId, $chatId, $action, $lessonId);
            return;
        }

        $telegram->answerCallbackQuery($callbackQueryId, 'Неизвестная команда');
    }

    private function handleLessonAction(
        TelegramService $telegram,
        string $callbackQueryId,
        int $chatId,
        string $action,
        int $lessonId,
    ): void {
        $lesson = Lesson::with(['child.parent', 'teacher'])->find($lessonId);

        if (! $lesson) {
            $telegram->answerCallbackQuery($callbackQueryId, 'Занятие не найдено');
            return;
        }

        $parent = $lesson->child->parent;

        if (! $parent || (int) $parent->telegram_chat_id !== $chatId) {
            $telegram->answerCallbackQuery($callbackQueryId, 'У вас нет доступа к этому занятию');
            return;
        }

        if ($lesson->status !== LessonStatus::Scheduled) {
            $telegram->answerCallbackQuery($callbackQueryId, 'Статус занятия уже изменён');
            return;
        }

        if ($action === 'confirm') {
            $lesson->update(['status' => LessonStatus::Confirmed]);
            $telegram->answerCallbackQuery($callbackQueryId, 'Занятие подтверждено!');
            $telegram->sendMessage($chatId, '✅ Вы подтвердили занятие.');
        } else {
            $lesson->update([
                'status' => LessonStatus::Cancelled,
                'cancel_reason' => 'Отменено родителем',
            ]);
            $telegram->answerCallbackQuery($callbackQueryId, 'Занятие отменено');
            $telegram->sendMessage($chatId, '❌ Вы отменили занятие.');
        }

        $teacher = $lesson->teacher;
        if ($teacher?->telegram_chat_id) {
            $teacher->notify(new LessonStatusChanged($lesson, $action === 'confirm' ? 'confirmed' : 'cancelled'));
        }

        Log::info("Lesson {$action}ed via Telegram", [
            'lesson_id' => $lesson->id,
            'parent_id' => $parent->id,
        ]);
    }
}
