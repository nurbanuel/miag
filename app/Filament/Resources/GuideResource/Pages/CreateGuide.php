<?php

namespace App\Filament\Resources\GuideResource\Pages;

use App\Filament\Resources\GuideResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateGuide extends CreateRecord
{
    protected static string $resource = GuideResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('savedGuides')
                ->label('Kayıtlı Rehberler')
                ->icon('heroicon-o-list-bullet')
                ->color('gray')
                ->url(static::getResource()::getUrl('index')),
        ];
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['author_id'] ??= \App\Models\Guide::defaultAuthorId();
        $data['category_id'] = \App\Models\Guide::rootCategoryId();

        return $data;
    }

    /** Kayıt sonrası listeye dönülür; "Kaydet ve yeni ekle" ise formu temizleyip sayfada kalır. */
    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }
}
