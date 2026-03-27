<?php

namespace App\Filament\Resources;

use App\Enums\LessonStatus;
use App\Enums\UserRole;
use App\Filament\Resources\LessonResource\Pages;
use App\Models\Lesson;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class LessonResource extends Resource
{
    protected static ?string $model = Lesson::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $modelLabel = 'Занятие';

    protected static ?string $pluralModelLabel = 'Занятия';

    protected static ?string $navigationLabel = 'Занятия';

    protected static ?string $navigationGroup = 'Расписание';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('child_id')
                    ->label('Ребёнок')
                    ->relationship('child', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('teacher_id')
                    ->label('Учитель')
                    ->relationship(
                        name: 'teacher',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) => $query->where('role', UserRole::Teacher),
                    )
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\DatePicker::make('date')
                    ->label('Дата')
                    ->displayFormat('d.m.Y')
                    ->required(),
                Forms\Components\TimePicker::make('start_time')
                    ->label('Начало')
                    ->seconds(false)
                    ->required(),
                Forms\Components\TimePicker::make('end_time')
                    ->label('Конец')
                    ->seconds(false)
                    ->after('start_time')
                    ->required(),
                Forms\Components\Select::make('status')
                    ->label('Статус')
                    ->options(LessonStatus::class)
                    ->default(LessonStatus::Scheduled)
                    ->required(),
                Forms\Components\Textarea::make('cancel_reason')
                    ->label('Причина отмены')
                    ->visible(fn (Forms\Get $get): bool => $get('status') === LessonStatus::Cancelled->value)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('date')
                    ->label('Дата')
                    ->date('d.m.Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('start_time')
                    ->label('Время')
                    ->formatStateUsing(fn ($record) => substr($record->start_time, 0, 5) . '–' . substr($record->end_time, 0, 5)),
                Tables\Columns\TextColumn::make('child.name')
                    ->label('Ребёнок')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('teacher.name')
                    ->label('Учитель')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->sortable(),
                Tables\Columns\IconColumn::make('schedule_template_id')
                    ->label('Шаблон')
                    ->icon(fn ($state) => $state ? 'heroicon-o-arrow-path' : 'heroicon-o-plus-circle')
                    ->tooltip(fn ($state) => $state ? 'Из шаблона' : 'Разовое')
                    ->color(fn ($state) => $state ? 'primary' : 'gray'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
                    ->options(LessonStatus::class),
                Tables\Filters\SelectFilter::make('child_id')
                    ->label('Ребёнок')
                    ->relationship('child', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('teacher_id')
                    ->label('Учитель')
                    ->relationship('teacher', 'name', fn (Builder $query) => $query->where('role', UserRole::Teacher))
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('date_range')
                    ->form([
                        Forms\Components\DatePicker::make('date_from')
                            ->label('С даты')
                            ->displayFormat('d.m.Y'),
                        Forms\Components\DatePicker::make('date_to')
                            ->label('По дату')
                            ->displayFormat('d.m.Y'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['date_from'], fn (Builder $q, $date) => $q->where('date', '>=', $date))
                            ->when($data['date_to'], fn (Builder $q, $date) => $q->where('date', '<=', $date));
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('confirm')
                    ->label('Подтвердить')
                    ->icon('heroicon-o-check')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (Lesson $record) => $record->status === LessonStatus::Scheduled)
                    ->action(fn (Lesson $record) => $record->update(['status' => LessonStatus::Confirmed])),
                Tables\Actions\Action::make('complete')
                    ->label('Проведено')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Lesson $record) => in_array($record->status, [LessonStatus::Scheduled, LessonStatus::Confirmed]))
                    ->action(fn (Lesson $record) => $record->update(['status' => LessonStatus::Completed])),
                Tables\Actions\Action::make('cancel')
                    ->label('Отменить')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Lesson $record) => in_array($record->status, [LessonStatus::Scheduled, LessonStatus::Confirmed]))
                    ->form([
                        Forms\Components\Textarea::make('cancel_reason')
                            ->label('Причина отмены'),
                    ])
                    ->action(fn (Lesson $record, array $data) => $record->update([
                        'status' => LessonStatus::Cancelled,
                        'cancel_reason' => $data['cancel_reason'] ?? null,
                    ])),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLessons::route('/'),
            'create' => Pages\CreateLesson::route('/create'),
            'edit' => Pages\EditLesson::route('/{record}/edit'),
        ];
    }
}
