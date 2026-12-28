<?php

namespace App\Providers;

use App\Filament\Resources\PlanAnualesGenerales\Pages\ConsultaExcelPlan;
use App\Models\Acuerdo;
use App\Models\ConsejoDireccion;
use App\Observers\AcuerdoObserver;
use App\Observers\ConsejoDireccionObserver;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Foundation\Vite;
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
        Carbon::setLocale(config('app.locale'));
        CarbonImmutable::setLocale(config('app.locale'));

        Acuerdo::observe(AcuerdoObserver::class);
        ConsejoDireccion::observe(ConsejoDireccionObserver::class);

        FilamentView::registerRenderHook(
            PanelsRenderHook::HEAD_END,
            fn () => app(Vite::class)(['resources/js/excel-consulta.js']),
            scopes: ConsultaExcelPlan::class,
        );

        // Los filtros de tabla se abren en un panel flotante: le damos una
        // altura máxima para que haga scroll interno en pantallas bajas.
        Table::configureUsing(function (Table $table): void {
            $table->filtersFormMaxHeight('70vh');
        });
    }
}
