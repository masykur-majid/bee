<?php

namespace App\Providers\Filament;

use App\Filament\Resources\Teaching\Assessments\AssessmentResource;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Enums\ThemeMode;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->maxContentWidth('full')
            ->sidebarWidth('md')
            ->collapsibleNavigationGroups(true)
            ->defaultThemeMode(ThemeMode::Light)
            ->login()
            ->colors([
                'primary' => Color::Blue,
                'ivory' => '#E2DFD7'
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverResources(in: app_path('Filament/Resources/BeeTheWord'), for: 'App\Filament\Resources\BeeTheWord')
            ->discoverResources(in: app_path('Filament/Resources/Teaching'), for: 'App\Filament\Resources\Teaching')
            ->discoverResources(in: app_path('Filament/Resources/Academic'), for: 'App\Filament\Resources\Academic')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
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
            ->homeUrl(
                function (): string {
               
                    $user = Filament::auth()->user();
                    $isStudent = $user && ($user->role === 'student' || (method_exists($user, 'hasRole') && $user->hasRole('student')));

                    return $isStudent
                        ? AssessmentResource::getUrl('index')
                        : '/admin';
                }
            )
            ;
    }

    

    public function boot(): void
    {
        NavigationGroup::configureUsing(function (NavigationGroup $group): void {
            $group->collapsed();
        });

    }
}
