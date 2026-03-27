<?php

namespace App\Filament\Resources\ScheduleTemplateResource\Pages;

use App\Filament\Resources\ScheduleTemplateResource;
use App\Models\Lesson;
use App\Models\ScheduleTemplate;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListScheduleTemplates extends ListRecords
{
    protected static string $resource = ScheduleTemplateResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
            Actions\Action::make('generate_lessons')
                ->label('Сгенерировать занятия')
                ->icon('heroicon-o-bolt')
                ->color('success')
                ->form([
                    Forms\Components\DatePicker::make('date_from')
                        ->label('С даты')
                        ->required()
                        ->default(now())
                        ->displayFormat('d.m.Y'),
                    Forms\Components\DatePicker::make('date_to')
                        ->label('По дату')
                        ->required()
                        ->default(now()->addWeeks(4))
                        ->after('date_from')
                        ->displayFormat('d.m.Y'),
                ])
                ->action(function (array $data): void {
                    $from = Carbon::parse($data['date_from']);
                    $to = Carbon::parse($data['date_to']);
                    $templates = ScheduleTemplate::where('is_active', true)->get();
                    $created = 0;

                    // Carbon: 1=Пн, 7=Вс; наш enum: 0=Пн, 6=Вс
                    foreach ($templates as $template) {
                        $carbonDay = $template->day_of_week + 1; // 0→1 (Пн), 6→7 (Вс)

                        $period = CarbonPeriod::create($from, $to);

                        foreach ($period as $date) {
                            if ($date->dayOfWeekIso !== $carbonDay) {
                                continue;
                            }

                            $exists = Lesson::where('schedule_template_id', $template->id)
                                ->where('date', $date->toDateString())
                                ->exists();

                            if ($exists) {
                                continue;
                            }

                            Lesson::create([
                                'child_id' => $template->child_id,
                                'teacher_id' => $template->teacher_id,
                                'schedule_template_id' => $template->id,
                                'date' => $date->toDateString(),
                                'start_time' => $template->start_time,
                                'end_time' => $template->end_time,
                            ]);

                            $created++;
                        }
                    }

                    Notification::make()
                        ->title("Создано занятий: {$created}")
                        ->success()
                        ->send();
                }),
        ];
    }
}
