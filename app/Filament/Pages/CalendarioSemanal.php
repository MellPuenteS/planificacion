<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Actividads\ActividadResource;
use App\Filament\Resources\PlanMensuals\PlanMensualResource;
use App\Models\Actividad;
use App\Models\ActividadOcurrencia;
use App\Models\PlanItem;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\User;
use BackedEnum;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;
use Throwable;

class CalendarioSemanal extends Page
{
    /**
     * Tipos de plan que alimentan el calendario personal. El plan general y
     * el anual se revisan en sus propios módulos para no saturar la semana.
     */
    private const TIPOS_CALENDARIO = [
        PlanTrabajo::TIPO_AREA,
        PlanTrabajo::TIPO_INDIVIDUAL,
        PlanTrabajo::TIPO_MENSUAL,
    ];

    protected static ?string $navigationLabel = 'Calendario semanal';

    protected static ?string $title = 'Calendario semanal';

    protected static ?int $navigationSort = 30;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected string $view = 'filament.pages.calendario-semanal';

    /**
     * Lunes de la semana que se está viendo, en formato AAAA-MM-DD.
     */
    #[Url(as: 'semana', except: null)]
    public ?string $semana = null;

    /**
     * Responsable por el que se filtra el calendario. Es útil para que un
     * administrador o director revise el plan de una persona concreta.
     */
    #[Url(as: 'responsable', except: null)]
    public ?string $responsableId = null;

    public static function getNavigationGroup(): ?string
    {
        return 'Planificación · Mensual';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('view_any_actividad') ?? false;
    }

    public function mount(): void
    {
        $this->semana = $this->semanaInicio()->toDateString();
    }

    public function getSubheading(): ?string
    {
        $inicio = $this->semanaInicio();

        return 'Vista de lunes a domingo. Incluye las actividades de tus planes individuales y los planes mensuales cargados ('
            .$inicio->format('d/m/Y').' al '.$inicio->addDays(6)->format('d/m/Y').').';
    }

    public function semanaAnterior(): void
    {
        $this->semana = $this->semanaInicio()->subWeek()->toDateString();
    }

    public function semanaSiguiente(): void
    {
        $this->semana = $this->semanaInicio()->addWeek()->toDateString();
    }

    public function semanaActual(): void
    {
        $this->semana = CarbonImmutable::now()->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
    }

    public function semanaInicio(): CarbonImmutable
    {
        try {
            $fecha = filled($this->semana)
                ? CarbonImmutable::parse((string) $this->semana)
                : CarbonImmutable::now();
        } catch (Throwable) {
            $fecha = CarbonImmutable::now();
        }

        return $fecha->startOfWeek(CarbonImmutable::MONDAY);
    }

    /**
     * Responsables disponibles para el filtro. Para un especialista solo
     * aparece él mismo; para un administrador, todos los que tengan planes.
     *
     * @return array<int, string>
     */
    public function responsables(): array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        return PlanTrabajo::query()
            ->visibleTo($user)
            ->whereIn('tipo', self::TIPOS_CALENDARIO)
            ->whereNotNull('usuario_id')
            ->with('usuario:id,name')
            ->get()
            ->pluck('usuario.name', 'usuario_id')
            ->filter(fn (mixed $nombre): bool => filled($nombre))
            ->unique()
            ->sort()
            ->all();
    }

    /**
     * Días de la semana con sus entradas ya ordenadas por hora.
     *
     * @return list<array{
     *     fecha: string,
     *     nombre: string,
     *     numero: string,
     *     es_hoy: bool,
     *     entradas: list<array<string, mixed>>
     * }>
     */
    public function dias(): array
    {
        $inicio = $this->semanaInicio();
        $fin = $inicio->addDays(6);
        $nombres = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
        $hoy = CarbonImmutable::now()->toDateString();

        $dias = [];

        for ($indice = 0; $indice < 7; $indice++) {
            $fecha = $inicio->addDays($indice);
            $dias[$fecha->toDateString()] = [
                'fecha' => $fecha->toDateString(),
                'nombre' => $nombres[$indice],
                'numero' => $fecha->format('d/m'),
                'es_hoy' => $fecha->toDateString() === $hoy,
                'entradas' => [],
            ];
        }

        $this->agregarActividades($dias, $inicio, $fin);
        $this->agregarItemsMensuales($dias, $inicio, $fin);

        foreach ($dias as &$dia) {
            usort($dia['entradas'], static function (array $a, array $b): int {
                return [$a['hora'] ?? '99:99', $a['titulo']] <=> [$b['hora'] ?? '99:99', $b['titulo']];
            });
        }

        unset($dia);

        return array_values($dias);
    }

    /**
     * @param  array<string, array<string, mixed>>  $dias
     */
    private function agregarActividades(array &$dias, CarbonImmutable $inicio, CarbonImmutable $fin): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return;
        }

        $puedeEditar = $user->can('update_actividad');

        $ocurrencias = ActividadOcurrencia::query()
            ->whereHas('actividad', fn (Builder $query): Builder => $query
                ->visibleTo($user)
                ->whereHas(
                    'planTrabajo',
                    fn (Builder $planQuery): Builder => $planQuery->whereIn('tipo', self::TIPOS_CALENDARIO),
                ))
            ->whereDate('fecha_inicio', '<=', $fin->toDateString())
            ->where(function (Builder $query) use ($inicio): void {
                $query
                    ->whereDate('fecha_fin', '>=', $inicio->toDateString())
                    ->orWhere(function (Builder $query) use ($inicio): void {
                        $query
                            ->whereNull('fecha_fin')
                            ->whereDate('fecha_inicio', '>=', $inicio->toDateString());
                    });
            })
            ->with(['actividad.planTrabajo.usuario', 'actividad.planTrabajo.area'])
            ->get();

        foreach ($ocurrencias as $ocurrencia) {
            $actividad = $ocurrencia->actividad;

            if (! $actividad instanceof Actividad || ! $this->coincideResponsable($actividad->planTrabajo?->usuario_id)) {
                continue;
            }

            $desde = $ocurrencia->fecha_inicio;
            $hasta = $ocurrencia->fecha_fin ?? $desde;
            $horaInicio = $ocurrencia->hora_inicio ?? $actividad->hora_inicio ?? $actividad->hora;

            foreach ($this->fechasDelRango($desde, $hasta, $inicio, $fin) as $fecha) {
                $this->agregarEntrada($dias, $fecha, [
                    'tipo' => 'actividad',
                    'titulo' => $actividad->descripcion,
                    'hora' => self::formatearHora($horaInicio),
                    'hora_fin' => self::formatearHora($ocurrencia->hora_fin ?? $actividad->hora_fin),
                    'lugar' => $ocurrencia->lugar ?? $actividad->lugar,
                    'estado' => $ocurrencia->estado ?? $actividad->estado,
                    'plan' => self::etiquetaPlan($actividad->planTrabajo?->tipo),
                    'responsable' => $actividad->planTrabajo?->usuario?->name,
                    'url' => $puedeEditar
                        ? ActividadResource::getUrl('edit', ['record' => $actividad])
                        : null,
                ]);
            }
        }

        // Actividades antiguas o creadas manualmente que todavía no tienen
        // ocurrencias: se muestran en su fecha de inicio.
        $actividadesSinOcurrencias = Actividad::query()
            ->visibleTo($user)
            ->whereHas(
                'planTrabajo',
                fn (Builder $planQuery): Builder => $planQuery->whereIn('tipo', self::TIPOS_CALENDARIO),
            )
            ->whereDoesntHave('ocurrencias')
            ->whereNotNull('fecha_inicio')
            ->whereDate('fecha_inicio', '<=', $fin->toDateString())
            ->where(function (Builder $query) use ($inicio): void {
                $query
                    ->whereDate('fecha_fin', '>=', $inicio->toDateString())
                    ->orWhere(function (Builder $query) use ($inicio): void {
                        $query
                            ->whereNull('fecha_fin')
                            ->whereDate('fecha_inicio', '>=', $inicio->toDateString());
                    });
            })
            ->with(['planTrabajo.usuario', 'planTrabajo.area'])
            ->get();

        foreach ($actividadesSinOcurrencias as $actividad) {
            if (! $this->coincideResponsable($actividad->planTrabajo?->usuario_id)) {
                continue;
            }

            $horaInicio = $actividad->hora_inicio ?? $actividad->hora;

            foreach ($this->fechasDelRango($actividad->fecha_inicio, $actividad->fecha_fin ?? $actividad->fecha_inicio, $inicio, $fin) as $fecha) {
                $this->agregarEntrada($dias, $fecha, [
                    'tipo' => 'actividad',
                    'titulo' => $actividad->descripcion,
                    'hora' => self::formatearHora($horaInicio),
                    'hora_fin' => self::formatearHora($actividad->hora_fin),
                    'lugar' => $actividad->lugar,
                    'estado' => $actividad->estado,
                    'plan' => self::etiquetaPlan($actividad->planTrabajo?->tipo),
                    'responsable' => $actividad->planTrabajo?->usuario?->name,
                    'url' => $puedeEditar
                        ? ActividadResource::getUrl('edit', ['record' => $actividad])
                        : null,
                ]);
            }
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $dias
     */
    private function agregarItemsMensuales(array &$dias, CarbonImmutable $inicio, CarbonImmutable $fin): void
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return;
        }

        $puedeVerPlanMensual = PlanMensualResource::canAccess();

        $items = PlanItem::query()
            ->whereBetween('fecha', [$inicio->toDateString(), $fin->toDateString()])
            ->whereHas('planMes.planTrabajo', fn (Builder $query): Builder => $query
                ->visibleTo($user)
                ->whereIn('tipo', self::TIPOS_CALENDARIO))
            ->with(['planMes.planTrabajo.usuario', 'planMes.planTrabajo.area'])
            ->get();

        foreach ($items as $item) {
            $plan = $item->planMes?->planTrabajo;

            if (! $this->coincideResponsable($plan?->usuario_id)) {
                continue;
            }

            $this->agregarEntrada($dias, $item->fecha, [
                'tipo' => 'plan',
                'titulo' => $item->descripcion,
                'hora' => self::formatearHora($item->hora_inicio),
                'hora_fin' => self::formatearHora($item->hora_fin),
                'lugar' => null,
                'estado' => $item->estado,
                'plan' => 'Plan mensual',
                'responsable' => $plan?->usuario?->name,
                'url' => $puedeVerPlanMensual && $item->planMes instanceof PlanMes
                    ? PlanMensualResource::getUrl('view', ['record' => $item->plan_mes_id])
                    : null,
            ]);
        }
    }

    /**
     * @param  array<string, array<string, mixed>>  $dias
     * @param  array<string, mixed>  $entrada
     */
    private function agregarEntrada(array &$dias, CarbonInterface $fecha, array $entrada): void
    {
        $clave = $fecha->toDateString();

        if (! isset($dias[$clave])) {
            return;
        }

        $dias[$clave]['entradas'][] = $entrada;
    }

    /**
     * @return list<CarbonImmutable>
     */
    private function fechasDelRango(
        CarbonInterface $desde,
        CarbonInterface $hasta,
        CarbonImmutable $limiteInicio,
        CarbonImmutable $limiteFin,
    ): array {
        $desde = CarbonImmutable::parse($desde->toDateString());
        $hasta = CarbonImmutable::parse($hasta->toDateString());

        if ($desde->lessThan($limiteInicio)) {
            $desde = $limiteInicio;
        }

        if ($hasta->greaterThan($limiteFin)) {
            $hasta = $limiteFin;
        }

        if ($hasta->lessThan($desde)) {
            return [];
        }

        $fechas = [];

        for ($fecha = $desde; $fecha->lessThanOrEqualTo($hasta); $fecha = $fecha->addDay()) {
            $fechas[] = $fecha;
        }

        return $fechas;
    }

    private function coincideResponsable(?int $usuarioId): bool
    {
        if (blank($this->responsableId)) {
            return true;
        }

        return (int) $this->responsableId === (int) $usuarioId;
    }

    private static function formatearHora(?string $hora): ?string
    {
        if (blank($hora)) {
            return null;
        }

        return substr($hora, 0, 5);
    }

    private static function etiquetaPlan(?string $tipo): string
    {
        return match ($tipo) {
            PlanTrabajo::TIPO_AREA => 'Plan del área',
            PlanTrabajo::TIPO_INDIVIDUAL => 'Plan individual',
            PlanTrabajo::TIPO_MENSUAL => 'Plan mensual',
            PlanTrabajo::TIPO_ANUAL => 'Plan anual',
            PlanTrabajo::TIPO_GENERAL => 'Plan general',
            default => 'Plan',
        };
    }
}
