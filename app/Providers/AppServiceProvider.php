<?php

namespace App\Providers;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Yönetim panelindeki tüm metin editörlerine hizalama butonları eklenir (editor-scripts);
        // hizalama etiketleri her editörde standart HTML'e çevrilir (App\Support\RichTextAlignment).
        \Filament\Forms\Components\RichEditor::configureUsing(function (\Filament\Forms\Components\RichEditor $editor): void {
            $editor
                ->afterStateHydrated(fn (\Filament\Forms\Components\RichEditor $component, ?string $state) => $component->state(\App\Support\RichTextAlignment::toEditor($state)))
                ->dehydrateStateUsing(fn (?string $state) => \App\Support\RichTextAlignment::toStorage($state));
        });

        // Schema::hasTable koruması, migration henüz çalışmamışken (ör. taze kurulum,
        // php artisan migrate komutunun kendisi) tüm artisan komutlarının kırılmasını önler.
        if (Schema::hasTable('site_settings')) {
            View::share('siteSettings', SiteSetting::first());
        }
    }
}
