<?php

namespace App\Providers\Filament;

use App\Filament\Resources\StudentArea\Pages\AssessmentLobby;
use App\Filament\Resources\StudentArea\Pages\StudentAssessmentPage;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Enums\ThemeMode;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->maxContentWidth('full')
            ->sidebarWidth('md')
            ->collapsibleNavigationGroups(true)
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('Teaching')
                    ->icon(Heroicon::AcademicCap),
                NavigationGroup::make()
                    ->label('Shop')
                    ->collapsed(),
            ])
            ->sidebarCollapsibleOnDesktop()
            ->defaultThemeMode(ThemeMode::Light)
            ->login()
            ->colors([
                'primary' => [
                50  => '#fefce8',
                100 => '#fef9c3',
                200 => '#fef08a',
                300 => '#fde047',
                400 => '#facc15',
                500 => '#facc15', // Toggle aktif, ring fokus, ikon aktif
                600 => '#facc15', // Tombol utama (tetap kuning cerah, bukan mustard)
                700 => '#eab308',
                800 => '#ca8a04',
                900 => '#a16207',
                950 => '#713f12',
            ],
            'gray'    => Color::Slate,          // Cool neutral slate (bersih tanpa tint kertas)
            'info'    => Color::hex('#3b82f6'), // Crisp Royal Blue
            'success' => Color::hex('#16a34a'), // Fresh Emerald Green
            'warning' => Color::hex('#f59e0b'), // Warm Marigold
            'danger'  => Color::hex('#dc2626'), // Crisp Red
        ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverResources(in: app_path('Filament/Resources/BeeTheWord'), for: 'App\Filament\Resources\BeeTheWord')
            ->discoverResources(in: app_path('Filament/Resources/Teaching'), for: 'App\Filament\Resources\Teaching')
            ->discoverResources(in: app_path('Filament/Resources/Academic'), for: 'App\Filament\Resources\Academic')
            ->discoverResources(in: app_path('Filament/Resources/StudentArea'), for: 'App\Filament\Resources\StudentArea')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->discoverPages(in: app_path('Filament/Resources/StudentArea/Pages'), for: 'App\Filament\Resources\StudentArea\Pages')
            ->pages([
                AssessmentLobby::class
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->plugins([
                FilamentShieldPlugin::make(),
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->brandName('moveforword')
            ->brandLogo(fn (): View => view('filament.resources.logo'))
            ->brandLogoHeight('2.1rem')
            ->profile()
            ;
    }

    

    public function boot(): void
    {
        NavigationGroup::configureUsing(function (NavigationGroup $group): void {
            $group->collapsed();
        });

    }
}
