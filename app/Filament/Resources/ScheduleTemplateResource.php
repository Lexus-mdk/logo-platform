<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Filament\Resources\ScheduleTemplateResource\Pages;
use App\Models\ScheduleTemplate;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ScheduleTemplateResource extends Resource
{
    protected static ?string $model = ScheduleTemplate::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $modelLabel = 'Шаблон расписания';

    protected static ?string $pluralModelLabel = 'Шаблоны расписания';

    protected static ?string $navigationLabel = 'Шаблоны';

    protected static ?string $navigationGroup = 'Расписание';

    protected static ?int $navigationSort = 1;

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
                Forms\Components\Select::make('day_of_week')
                    ->label('День недели')
                    ->options(ScheduleTemplate::DAYS)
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
                Forms\Components\Toggle::make('is_active')
                    ->label('Активен')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('child.name')
                    ->label('Ребёнок')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('teacher.name')
                    ->label('Учитель')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('day_of_week')
                    ->label('День')
                    ->formatStateUsing(fn (int $state): string => ScheduleTemplate::DAYS[$state] ?? '')
                    ->sortable(),
                Tables\Columns\TextColumn::make('start_time')
                    ->label('Начало')
                    ->time('H:i'),
                Tables\Columns\TextColumn::make('end_time')
                    ->label('Конец')
                    ->time('H:i'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Активен')
                    ->boolean(),
                Tables\Columns\TextColumn::make('lessons_count')
                    ->label('Занятий')
                    ->counts('lessons')
                    ->sortable(),
            ])
            ->filters([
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
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Активен'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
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
            'index' => Pages\ListScheduleTemplates::route('/'),
            'create' => Pages\CreateScheduleTemplate::route('/create'),
            'edit' => Pages\EditScheduleTemplate::route('/{record}/edit'),
        ];
    }
}
