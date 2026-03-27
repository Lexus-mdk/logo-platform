<?php

namespace App\Filament\Resources\ChildResource\RelationManagers;

use App\Models\Note;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class NotesRelationManager extends RelationManager
{
    protected static string $relationship = 'notes';

    protected static ?string $title = 'Заметки';

    protected static ?string $modelLabel = 'Заметку';

    protected static ?string $pluralModelLabel = 'Заметки';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Textarea::make('content')
                    ->label('Текст заметки')
                    ->required()
                    ->rows(4)
                    ->columnSpanFull(),
                Forms\Components\FileUpload::make('new_attachments')
                    ->label('Файлы')
                    ->multiple()
                    ->disk('public')
                    ->directory('note-attachments')
                    ->storeFileNamesIn('original_file_names')
                    ->maxSize(10240)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('content')
                    ->label('Текст')
                    ->limit(80)
                    ->wrap(),
                Tables\Columns\TextColumn::make('author.name')
                    ->label('Автор'),
                Tables\Columns\TextColumn::make('attachments_count')
                    ->label('Файлы')
                    ->counts('attachments'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['author_id'] = auth()->id();
                        return $data;
                    })
                    ->after(function (Model $record, array $data) {
                        self::syncAttachments($record, $data);
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->mutateRecordDataUsing(function (array $data, Note $record): array {
                        $data['new_attachments'] = $record->attachments
                            ->pluck('file_path')
                            ->toArray();
                        return $data;
                    })
                    ->after(function (Model $record, array $data) {
                        self::syncAttachments($record, $data);
                    }),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function syncAttachments(Model $record, array $data): void
    {
        $newFiles = $data['new_attachments'] ?? [];
        $originalNames = $data['original_file_names'] ?? [];

        $existingPaths = $record->attachments->pluck('file_path', 'id')->toArray();

        // Delete removed attachments
        foreach ($existingPaths as $id => $path) {
            if (! in_array($path, $newFiles)) {
                Storage::disk('public')->delete($path);
                $record->attachments()->where('id', $id)->delete();
            }
        }

        // Add new attachments
        foreach ($newFiles as $key => $filePath) {
            if (! $filePath || in_array($filePath, $existingPaths)) {
                continue;
            }

            $record->attachments()->create([
                'file_path' => $filePath,
                'original_name' => $originalNames[$key] ?? basename($filePath),
            ]);
        }
    }
}
