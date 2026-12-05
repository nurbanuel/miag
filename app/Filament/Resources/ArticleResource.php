<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ArticleResource\Pages;
use App\Filament\Resources\ArticleResource\RelationManagers;
use App\Models\Article;
use App\Filament\Support\ContentForm;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'İçerik Yönetimi';

    protected static ?string $modelLabel = 'Yazı';

    protected static ?string $pluralModelLabel = 'Yazılar';

    protected static ?string $navigationLabel = 'Yazılar';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('author_id')
                    ->label('Yazar')
                    ->relationship('author', 'name')
                    ->required(),
                ...ContentForm::titleSpotContent(contentRequired: true, spotRequired: true),
                ...ContentForm::categorySelects(),
                ContentForm::featuredImage('articles'),
                Forms\Components\DateTimePicker::make('published_at')
                    ->label('Yayın Tarihi'),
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
                Tables\Columns\TextColumn::make('category.name')->label('Kategori')->badge()->sortable(),
                Tables\Columns\TextColumn::make('author.name')
                    ->label('Yazar')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('slug')
                    ->label('URL Uzantısı (Slug)')
                    ->searchable(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Başlık')
                    ->searchable(),
                Tables\Columns\TextColumn::make('published_at')
                    ->label('Yayın Tarihi')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Oluşturulma Tarihi')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Güncellenme Tarihi')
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
            ->filters([
                ContentForm::activeFilter(),
                Tables\Filters\TernaryFilter::make('is_featured')->label('Manşette'),
                Tables\Filters\TernaryFilter::make('show_in_news')->label('Haberlerde'),
            ])
            ->actions([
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
        return [
            //
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        // Pasif içerikler de panelde listelenir ve düzenlenebilir.
        // Rehberler kategorisindeki içerikler "Rehberler" ekranında yönetilir; Yazılar listesinde görünmez.
        return parent::getEloquentQuery()
            ->withoutGlobalScope('active')
            ->whereDoesntHave('category', fn (Builder $q) => $q->where('name', 'Rehberler'));
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListArticles::route('/'),
            'create' => Pages\CreateArticle::route('/create'),
            'edit' => Pages\EditArticle::route('/{record}/edit'),
        ];
    }
}
