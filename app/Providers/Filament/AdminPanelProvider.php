<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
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
            ->path('admin')
            ->brandName('Planificación')
            ->brandLogo(fn (): Htmlable => view('filament.partials.brand-logo'))
            ->brandLogoHeight('3rem')
            ->font('Instrument Sans')
            ->darkMode(true)
            ->login()
            // 🔑 IDENTIDAD VISUAL CUPET: Verde institucional y Rojo
            ->colors([
                'primary' => Color::hex('#006233'), // Verde CUPET
                'danger' => Color::hex('#E30613'),  // Rojo CUPET
                'success' => Color::Green,
                'warning' => Color::Amber,
                'info' => Color::Sky,
            ])
            ->viteTheme('resources/css/filament/admin/theme.css')
            
            ->databaseNotifications('30 s')
            ->topNavigation()
            ->maxContentWidth(Width::Full)
            ->navigationGroups([
                NavigationGroup::make('Planificación · Plan Anual RHD')->collapsible(),
                NavigationGroup::make('Planificación · Individual')->collapsible(),
                NavigationGroup::make('Planificación · Mensual')->collapsible(),
                NavigationGroup::make('Consejo de dirección')->collapsible(),
                NavigationGroup::make('Administración')->collapsible(),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([Dashboard::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')

            // 🔑 JS PERSONALIZADO (Árbol y Clic en fila) - INTACTO
            ->renderHook(
                PanelsRenderHook::BODY_END,
                fn (): string => '<script>
                    window.__collapsedTreeBranches = window.__collapsedTreeBranches || new Set();
                    window.__treeKey = function (grupo, ruta) {
                        return String(grupo || "") + "::" + String(ruta || "");
                    };
                    window.applyTreeCollapsedState = function () {
                        const cells = document.querySelectorAll(".tree-cell[data-ruta]");
                        cells.forEach(function (cell) {
                            const grupo = cell.getAttribute("data-grupo") || "";
                            const ruta = cell.getAttribute("data-ruta") || "";
                            let hidden = false;
                            window.__collapsedTreeBranches.forEach(function (key) {
                                const separator = key.indexOf("::");
                                const keyGrupo = key.slice(0, separator);
                                const keyRuta = key.slice(separator + 2);
                                if (keyGrupo === grupo && ruta.indexOf(keyRuta + "/") === 0) {
                                    hidden = true;
                                }
                            });
                            const tr = cell.closest("tr");
                            if (tr) tr.style.display = hidden ? "none" : "";
                        });
                        cells.forEach(function (cell) {
                            const toggle = cell.querySelector(".tree-toggle");
                            if (! toggle) return;
                            const grupo = cell.getAttribute("data-grupo") || "";
                            const ruta = cell.getAttribute("data-ruta") || "";
                            const collapsed = window.__collapsedTreeBranches.has(window.__treeKey(grupo, ruta));
                            toggle.classList.toggle("collapsed", collapsed);
                            toggle.textContent = collapsed ? "+" : "−";
                        });
                    };
                    window.toggleTreeRow = function (btn, parentRuta, grupo) {
                        const key = window.__treeKey(grupo, parentRuta);
                        if (window.__collapsedTreeBranches.has(key)) {
                            window.__collapsedTreeBranches.delete(key);
                        } else {
                            window.__collapsedTreeBranches.add(key);
                        }
                        window.applyTreeCollapsedState();
                    };
                    const registerTreeMorphHook = function () {
                        if (! window.Livewire) return;
                        window.Livewire.hook("morphed", function () {
                            window.applyTreeCollapsedState();
                        });
                    };
                    if (window.Livewire) {
                        registerTreeMorphHook();
                    } else {
                        document.addEventListener("livewire:init", registerTreeMorphHook);
                    }
                    document.addEventListener("click", function(e) {
                        const row = e.target.closest("tr.fi-ta-row");
                        if (row && row.closest(".fi-ta-table-custom") &&
                            !e.target.closest("button") &&
                            !e.target.closest("a") &&
                            !e.target.closest("input") &&
                            !e.target.closest(".tree-toggle")) {
                            const customCb = row.querySelector(".custom-checkbox");
                            if (customCb && !customCb.disabled) {
                                customCb.checked = !customCb.checked;
                                customCb.dispatchEvent(new Event("change", { bubbles: true }));
                            }
                        }
                    });
                </script>'
            )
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
            ->authMiddleware([Authenticate::class]);
    }

    public function boot(): void
    {
        app()->setLocale('es');
    }
}
