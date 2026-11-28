<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ResumeResource\Pages;
use App\Models\Resume;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ResumeResource extends Resource
{
    protected static ?string $model = Resume::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'İçerik Yönetimi';

    protected static ?string $modelLabel = 'Başkan';

    protected static ?string $pluralModelLabel = 'Başkan';

    protected static ?string $navigationLabel = 'Başkan';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('full_name')
                    ->label('Ad Soyad')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('title')
                    ->label('Unvan/Görev')
                    ->maxLength(255),
                Forms\Components\FileUpload::make('image')
                    ->label('Fotoğraf')
                    ->image()
                    ->imageEditor()
                    ->disk('public')
                    ->directory('resumes')
                    ->columnSpanFull(),
                Forms\Components\Section::make('Başkanın Özgeçmişi')
                    ->description('Başkan sayfasında "Başkanın Özgeçmişi" bölümünde gösterilir.')
                    ->schema([
                        \App\Filament\Support\ContentForm::editor('content')
                            ->hiddenLabel()
                            ->required(),
                    ]),
                Forms\Components\Section::make('Başkanın Mesajı')
                    ->description('Başkan sayfasında "Başkanın Mesajı" bölümünde gösterilir. Boş bırakılırsa sayfada "yakında yayımlanacaktır" notu gösterilir.')
                    ->schema([
                        \App\Filament\Support\ContentForm::editor('message')
                            ->hiddenLabel(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('Fotoğraf')
                    ->disk('public')
                    ->circular(),
                Tables\Columns\TextColumn::make('full_name')
                    ->label('Ad Soyad')
                    ->searchable(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Unvan/Görev')
                    ->searchable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Güncellenme Tarihi')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('id')
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListResumes::route('/'),
            'create' => Pages\CreateResume::route('/create'),
            'edit' => Pages\EditResume::route('/{record}/edit'),
        ];
    }
}
