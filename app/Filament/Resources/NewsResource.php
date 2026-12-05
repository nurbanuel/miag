<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NewsResource\Pages;
use App\Models\News;
use App\Filament\Support\ContentForm;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NewsResource extends Resource
{
    protected static ?string $model = News::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationGroup = 'İçerik Yönetimi';

    protected static ?string $modelLabel = 'MİARGEM’den İçeriği';

    protected static ?string $pluralModelLabel = 'MİARGEM’den';

    protected static ?string $navigationLabel = 'MİARGEM’den';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                ...ContentForm::titleSpotContent(contentRequired: true),
                ...ContentForm::categorySelects(),
                ContentForm::featuredImage('news'),
                Forms\Components\DatePicker::make('published_at')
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
                Tables\Columns\ImageColumn::make('featured_image')->label('Görsel')->square(),
                Tables\Columns\TextColumn::make('title')->label('Başlık')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('category.name')->label('Kategori')->badge()->sortable(),
                Tables\Columns\TextColumn::make('published_at')->label('Yayın Tarihi')->date('d.m.Y')->sortable(),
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
            'index' => Pages\ListNews::route('/'),
            'create' => Pages\CreateNews::route('/create'),
            'edit' => Pages\EditNews::route('/{record}/edit'),
        ];
    }
}
