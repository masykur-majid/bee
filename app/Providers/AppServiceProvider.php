<?php

namespace App\Providers;

use Filament\Facades\Filament;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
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
        Filament::serving(function (): void {
            $user = Auth::user();

            if (! $user) {
                return;
            }

            // Sesuaikan pengecekan role siswa di proyekmu (Spatie hasRole atau kolom role)
            $isStudent = method_exists($user, 'hasRole')
                ? $user->hasRole('student')
                : ($user->role === 'student');

            if ($isStudent) {
                Filament::getCurrentPanel()?->topNavigation(true);
            }
        });

        Table::configureUsing(function (Table $table): void {
            $table
                ->recordUrl(null)
                ->recordAction(null);
        });
    }
}
