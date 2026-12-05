<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GuideResource\Pages;
use App\Filament\Support\ContentForm;
use App\Models\Guide;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class GuideResource extends Resource
{
    protected static ?string $model = Guide::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'İçerik Yönetimi';

    protected static ?string $navigationLabel = 'Rehberler';

    protected static ?string $pluralModelLabel = 'Rehberler';

    protected static ?string $modelLabel = 'Rehber';

    protected static ?string $slug = 'rehberler';

    /** Menüdeki "Rehberler" bağlantısı doğrudan veri giriş (yeni kayıt) sayfasını açar. */
    public static function getNavigationUrl(): string
    {
        return static::getUrl('create');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('category_id')
                    ->label('Ana Kategori')
                    ->options(fn () => \App\Models\Category::whereKey(Guide::rootCategoryId())->pluck('name', 'id'))
                    ->default(fn () => Guide::rootCategoryId())
                    ->afterStateHydrated(fn (Forms\Components\Select $component) => $component->state(Guide::rootCategoryId()))
                    ->disabled()
                    ->dehydrated(false)
                    ->helperText('Rehberler bu ekrandan her zaman "Rehberler" ana kategorisi altında kaydedilir.'),
                Forms\Components\Select::make('sub_category_id')
                    ->label('Alt Kategori')
                    ->options(fn () => Guide::subCategoryOptions())
                    ->required()
                    ->native(false),
                ...ContentForm::titleSpotContent(contentRequired: true),
                ContentForm::featuredImage('guides', 'featured_image', 'Kapak Görseli')
                    ->disk('public')
                    ->visibility('public')
                    ->deletable(true)
                    ->openable()
                    ->downloadable(),
                Forms\Components\DateTimePicker::make('published_at')
                    ->label('Yayın Tarihi')
                    ->default(now()),
                ContentForm::activeToggle(),
                Forms\Components\Toggle::make('is_featured')
                    ->label('Manşette Yer Alsın')
                    ->helperText('İşaretli yayınlar ana sayfa manşet slider\'ında gösterilir (en son yüklenen 5 yayın).')
                    ->default(false),
                Forms\Components\Toggle::make('show_in_news')
                    ->label('Haberlerde Yer Alsın')
                    ->helperText('İşaretli yayınlar ana sayfadaki "MİARGEM’den" bölümünde gösterilir.')
                    ->default(false),
                Forms\Components\DateTimePicker::make('visibility_start')
                    ->label('Manşet Görünürlük Başlangıcı'),
                Forms\Components\DateTimePicker::make('visibility_end')
                    ->label('Manşet Görünürlük Bitişi')
                    ->after('visibility_start'),
                Forms\Components\Toggle::make('has_360_badge')
                    ->label('360° Etki Analizi Rozeti')
                    ->default(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('subCategory.name')->label('Alt Kategori')->badge()->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Başlık')
                    ->limit(80)
                    ->searchable(),
                Tables\Columns\TextColumn::make('slug')
                    ->label('URL Uzantısı (Slug)')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('published_at')
                    ->label('Yayın Tarihi')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Oluşturulma Tarihi')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\ToggleColumn::make('is_featured')
                    ->label('Manşet')
                    ->onIcon('heroicon-m-star')
                    ->onColor('warning'),
                Tables\Columns\ToggleColumn::make('show_in_news')
                    ->label('Haberlerde')
                    ->onIcon('heroicon-m-newspaper'),
                ContentForm::activeColumn(),
            ])
            ->defaultSort('published_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('sub_category_id')
                    ->label('Alt Kategori')
                    ->options(fn () => Guide::subCategoryOptions()),
                ContentForm::activeFilter(),
                Tables\Filters\TernaryFilter::make('is_featured')->label('Manşette'),
                Tables\Filters\TernaryFilter::make('show_in_news')->label('Haberlerde'),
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

    public static function getEloquentQuery(): Builder
    {
        // Pasif içerikler de panelde listelenir ve düzenlenebilir.
        return parent::getEloquentQuery()->withoutGlobalScope('active');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGuides::route('/'),
            'create' => Pages\CreateGuide::route('/create'),
            'edit' => Pages\EditGuide::route('/{record}/edit'),
        ];
    }
}
