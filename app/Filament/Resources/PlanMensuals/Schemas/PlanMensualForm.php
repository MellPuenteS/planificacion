<?php

namespace App\Filament\Resources\PlanMensuals\Schemas;

use App\Models\Area;
use App\Models\PlanMes;
use App\Models\PlanTrabajo;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class PlanMensualForm
{
    /**
     * @param  string|null  $tipoPorDefecto  tipo del plan al crear desde este
     *                                       recurso: mensual (No. 2) o individual (No. 3)
     */
    public static function configure(Schema $schema, ?string $tipoPorDefecto = null): Schema
    {
        $esIndividual = fn (?PlanMes $record): bool => $record instanceof PlanMes
            ? $record->esIndividual()
            : $tipoPorDefecto === PlanMes::TIPO_INDIVIDUAL;

        $esMensual = fn (?PlanMes $record): bool => $record instanceof PlanMes
            ? ! $record->esIndividual()
            : $tipoPorDefecto !== PlanMes::TIPO_INDIVIDUAL;

        return $schema
            ->components([
                Section::make('Plan y período')
                    ->columns(2)
                    ->schema([
                        Select::make('plan_trabajo_id')
                            ->label('Plan de trabajo')
                            ->options(fn (): array => self::opcionesPlanes($tipoPorDefecto))
                            ->searchable()
                            ->preload()
                            ->required(fn (?PlanMes $record): bool => $record instanceof PlanMes
                                || (auth()->user()?->hasRole('administrador') ?? false))
                            ->visible(fn (?PlanMes $record): bool => $record instanceof PlanMes
                                || (auth()->user()?->hasRole('administrador') ?? false))
                            ->live()
                            ->disabledOn('edit')
                            ->helperText('El plan mensual corresponde al área del director; el individual, al especialista.'),
                        Text::make(fn (): string => self::descripcionPlanAutomatico($tipoPorDefecto))
                            ->visible(fn (?PlanMes $record): bool => ! ($record instanceof PlanMes)
                                && ! (auth()->user()?->hasRole('administrador') ?? false))
                            ->columnSpanFull(),
                        Select::make('mes')
                            ->label('Mes')
                            ->options(PlanMes::MESES)
                            ->required()
                            ->disabledOn('edit'),
                        TextInput::make('anio')
                            ->label('Año que se reporta')
                            ->numeric()
                            ->minValue(2000)
                            ->maxValue(2100)
                            ->default(fn (): int => (int) now()->year),
                        TextInput::make('entidad')
                            ->label('Entidad')
                            ->maxLength(255)
                            ->placeholder('Nombre de la entidad o área'),
                        Select::make('estado')
                            ->label('Estado')
                            ->options([
                                PlanMes::ESTADO_BORRADOR => 'Borrador',
                                PlanMes::ESTADO_ENVIADO => 'Enviado',
                                PlanMes::ESTADO_APROBADO => 'Aprobado',
                            ])
                            ->default(PlanMes::ESTADO_BORRADOR)
                            ->required(),
                    ]),

                Section::make('Tareas principales del mes')
                    ->description('Se muestran como 1), 2), 3) en el modelo del plan, con su lineamiento.')
                    ->visible($esIndividual)
                    ->schema([
                        Repeater::make('tareas_principales')
                            ->label('Tareas principales')
                            ->schema([
                                Textarea::make('descripcion')
                                    ->label('Tarea')
                                    ->rows(2)
                                    ->required()
                                    ->columnSpan(2),
                                TextInput::make('lineamiento')
                                    ->label('Lineamiento')
                                    ->maxLength(255),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->addActionLabel('Agregar tarea')
                            ->reorderable()
                            ->helperText('Las tareas importadas desde un documento aparecen en el detalle del plan y también se incluyen al imprimir.')
                            ->columnSpanFull(),
                    ]),

                Section::make('a) Breve valoración cualitativa')
                    ->description('Sobre el cumplimiento de las tareas principales del mes. La escribe el usuario; el sistema no la genera.')
                    ->schema([
                        Textarea::make('valoracion_cualitativa')
                            ->label('')
                            ->rows(6)
                            ->placeholder('Escriba aquí la valoración cualitativa del cumplimiento del mes.')
                            ->columnSpanFull(),
                    ]),

                Section::make('Informe resumen del cumplimiento (Modelo No. 2)')
                    ->description('Tabla por capítulos y grupos. El usuario llena los conteos y los datos de cada actividad; después se exporta en el reporte de cumplimiento.')
                    ->visible($esMensual)
                    ->schema([
                        Repeater::make('informe_cumplimiento')
                            ->label('Capítulos')
                            ->addActionLabel('Agregar capítulo')
                            ->itemLabel(fn (array $state): ?string => filled($state['nombre'] ?? null)
                                ? (string) $state['nombre']
                                : 'Capítulo')
                            ->collapsible()
                            ->collapsed()
                            ->cloneable()
                            ->schema([
                                TextInput::make('numero')
                                    ->label('No.')
                                    ->maxLength(16),
                                TextInput::make('nombre')
                                    ->label('Capítulo')
                                    ->required()
                                    ->maxLength(255)
                                    ->columnSpan(3),
                                Repeater::make('grupos')
                                    ->label('Grupos')
                                    ->addActionLabel('Agregar grupo')
                                    ->itemLabel(fn (array $state): ?string => filled($state['nombre'] ?? null)
                                        ? (string) $state['nombre']
                                        : 'Grupo')
                                    ->collapsible()
                                    ->collapsed()
                                    ->columnSpanFull()
                                    ->schema([
                                        TextInput::make('nombre')
                                            ->label('Grupo')
                                            ->required()
                                            ->maxLength(255)
                                            ->columnSpanFull(),
                                        Repeater::make('actividades')
                                            ->label('Actividades')
                                            ->addActionLabel('Agregar actividad')
                                            ->itemLabel(fn (array $state): ?string => filled($state['descripcion'] ?? null)
                                                ? str((string) $state['descripcion'])->limit(60)->toString()
                                                : 'Actividad')
                                            ->collapsible()
                                            ->collapsed()
                                            ->columnSpanFull()
                                            ->columns(4)
                                            ->schema([
                                                TextInput::make('numero')
                                                    ->label('No.')
                                                    ->maxLength(16),
                                                TextInput::make('dias')
                                                    ->label('Días del mes')
                                                    ->maxLength(255)
                                                    ->placeholder('Ej.: 18,24,30'),
                                                Textarea::make('descripcion')
                                                    ->label('Actividad')
                                                    ->rows(2)
                                                    ->required()
                                                    ->columnSpan(2),
                                                TextInput::make('cumplidas')
                                                    ->label('Cumplidas')
                                                    ->numeric()
                                                    ->default(0)
                                                    ->minValue(0),
                                                TextInput::make('incumplidas')
                                                    ->label('Incumplidas')
                                                    ->numeric()
                                                    ->default(0)
                                                    ->minValue(0),
                                                TextInput::make('suspendidas')
                                                    ->label('Suspendidas')
                                                    ->numeric()
                                                    ->default(0)
                                                    ->minValue(0),
                                                TextInput::make('pospuestas')
                                                    ->label('Pospuestas')
                                                    ->numeric()
                                                    ->default(0)
                                                    ->minValue(0),
                                                TextInput::make('pendientes_ejecutar')
                                                    ->label('Pendientes por ejecutar')
                                                    ->numeric()
                                                    ->default(0)
                                                    ->minValue(0),
                                                TextInput::make('pendientes_reportar')
                                                    ->label('Pendientes por reportar')
                                                    ->numeric()
                                                    ->default(0)
                                                    ->minValue(0),
                                                TextInput::make('tareas_extraplanes')
                                                    ->label('Tareas extraplanes')
                                                    ->numeric()
                                                    ->default(0)
                                                    ->minValue(0),
                                                TextInput::make('oace_area')
                                                    ->label('OACE del área del ministerio')
                                                    ->maxLength(255),
                                                TextInput::make('hora')
                                                    ->label('Hora')
                                                    ->maxLength(255),
                                                TextInput::make('lugar')
                                                    ->label('Lugar')
                                                    ->maxLength(255),
                                                TextInput::make('dirige')
                                                    ->label('Dirige')
                                                    ->maxLength(255)
                                                    ->helperText('Cargo del dirigente. No se permiten nombres.'),
                                                TextInput::make('participantes')
                                                    ->label('Participantes')
                                                    ->maxLength(255),
                                            ]),
                                    ]),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                    ]),

                Section::make('Firmas del informe')
                    ->columns(2)
                    ->schema([
                        TextInput::make('elaborado_por')
                            ->label('Nombre(s), apellidos del que presenta el informe')
                            ->maxLength(255),
                        TextInput::make('elaborado_por_cargo')
                            ->label('Cargo del que presenta el informe')
                            ->maxLength(255),
                        TextInput::make('aprobado_por')
                            ->label('Nombre del que aprueba')
                            ->maxLength(255),
                        TextInput::make('aprobado_por_cargo')
                            ->label('Cargo del que aprueba')
                            ->maxLength(255),
                    ]),
            ]);
    }

    /**
     * Planes que puede elegir el usuario al crear un plan del mes.
     *
     * El plan mensual (Modelo No. 2) se asocia al plan del área o al plan
     * anual de esa área. El individual (Modelo No. 3) se asocia al plan
     * individual del propio especialista.
     *
     * @return array<int, string>
     */
    public static function opcionesPlanes(?string $tipoPorDefecto = null): array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return [];
        }

        $esIndividual = $tipoPorDefecto === PlanMes::TIPO_INDIVIDUAL;

        return PlanTrabajo::query()
            ->visibleTo($user)
            ->when(
                $esIndividual,
                fn (Builder $query): Builder => $query
                    ->where('tipo', PlanTrabajo::TIPO_INDIVIDUAL)
                    ->when(
                        $user->hasRole('especialista') || ! $user->hasRole('administrador'),
                        fn (Builder $query): Builder => $query->where('usuario_id', $user->id),
                    ),
                fn (Builder $query): Builder => $query
                    ->whereIn('tipo', [PlanTrabajo::TIPO_AREA, PlanTrabajo::TIPO_ANUAL])
                    ->when(
                        $user->hasRole('director'),
                        fn (Builder $query): Builder => $query->where('tipo', PlanTrabajo::TIPO_AREA),
                    ),
            )
            ->with(['area', 'usuario'])
            ->orderByDesc('anio')
            ->orderBy('tipo')
            ->get()
            ->mapWithKeys(fn (PlanTrabajo $plan): array => [
                $plan->id => self::etiquetaPlan($plan),
            ])
            ->all();
    }

    /**
     * Texto que explica a qué plan se asociará el plan del mes cuando el
     * usuario no elige uno (director o especialista).
     */
    public static function descripcionPlanAutomatico(?string $tipoPorDefecto = null): string
    {
        $user = auth()->user();

        if ($tipoPorDefecto === PlanMes::TIPO_INDIVIDUAL) {
            return 'El plan individual se asociará a tu plan anual individual del año seleccionado. Si aún no existe, se creará automáticamente al guardar.';
        }

        $area = $user instanceof User ? $user->area?->name : null;

        return $area
            ? "El plan mensual se asociará al plan del área «{$area}» del año seleccionado. Si aún no existe, se creará automáticamente al guardar."
            : 'El plan mensual se asociará al plan del área del director. Si aún no existe, se creará automáticamente al guardar.';
    }

    /**
     * Devuelve el plan de trabajo al que se colgará el plan del mes. Si el
     * usuario no eligió uno (los directores y especialistas no ven el
     * selector) se reutiliza o crea el plan contenedor de su área o el suyo
     * individual.
     */
    public static function resolverPlanTrabajo(
        User $user,
        array $data,
        ?string $tipoPorDefecto = null,
    ): PlanTrabajo {
        $planId = $data['plan_trabajo_id'] ?? null;

        if (filled($planId)) {
            $query = PlanTrabajo::query()->visibleTo($user);

            if ($tipoPorDefecto === PlanMes::TIPO_INDIVIDUAL) {
                $query
                    ->where('tipo', PlanTrabajo::TIPO_INDIVIDUAL)
                    ->where('usuario_id', $user->getKey());
            } elseif ($tipoPorDefecto === PlanMes::TIPO_MENSUAL) {
                $query->whereIn(
                    'tipo',
                    $user->hasRole('director')
                        ? [PlanTrabajo::TIPO_AREA]
                        : [PlanTrabajo::TIPO_AREA, PlanTrabajo::TIPO_ANUAL],
                );
            }

            $plan = $query->find($planId);

            abort_unless($plan instanceof PlanTrabajo, 403);

            return $plan;
        }

        $anio = (int) ($data['anio'] ?? now()->year);

        if ($tipoPorDefecto === PlanMes::TIPO_INDIVIDUAL) {
            abort_unless($user->hasRole('especialista'), 403);

            return PlanTrabajo::query()->firstOrCreate(
                [
                    'tipo' => PlanTrabajo::TIPO_INDIVIDUAL,
                    'usuario_id' => $user->getKey(),
                    'anio' => $anio,
                ],
                [
                    'ambito' => PlanTrabajo::AMBITO_INDIVIDUAL,
                    'mes' => null,
                    'area_id' => $user->area_id,
                    'estado' => 'borrador',
                ],
            );
        }

        if ($tipoPorDefecto === PlanMes::TIPO_MENSUAL && $user->hasRole('director')) {
            abort_if($user->area_id === null, 403);

            return PlanTrabajo::query()->firstOrCreate(
                [
                    'tipo' => PlanTrabajo::TIPO_AREA,
                    'area_id' => $user->area_id,
                    'anio' => $anio,
                ],
                [
                    'ambito' => PlanTrabajo::AMBITO_AREA,
                    'mes' => null,
                    'usuario_id' => $user->id,
                    'estado' => 'borrador',
                ],
            );
        }

        if ($tipoPorDefecto === null && $user->hasRole('director')) {
            abort_if($user->area_id === null, 403);

            return PlanTrabajo::query()->firstOrCreate(
                [
                    'tipo' => PlanTrabajo::TIPO_AREA,
                    'area_id' => $user->area_id,
                    'anio' => $anio,
                ],
                [
                    'ambito' => PlanTrabajo::AMBITO_AREA,
                    'mes' => null,
                    'usuario_id' => $user->id,
                    'estado' => 'borrador',
                ],
            );
        }

        if ($tipoPorDefecto === null && $user->hasRole('especialista')) {
            return PlanTrabajo::query()->firstOrCreate(
                [
                    'tipo' => PlanTrabajo::TIPO_INDIVIDUAL,
                    'usuario_id' => $user->id,
                    'anio' => $anio,
                ],
                [
                    'ambito' => PlanTrabajo::AMBITO_INDIVIDUAL,
                    'mes' => null,
                    'area_id' => $user->area_id,
                    'estado' => 'borrador',
                ],
            );
        }

        abort(403);
    }

    public static function etiquetaPlan(PlanTrabajo $plan): string
    {
        $tipo = match ($plan->tipo) {
            PlanTrabajo::TIPO_AREA => 'Plan del área',
            PlanTrabajo::TIPO_ANUAL => 'Plan anual',
            PlanTrabajo::TIPO_INDIVIDUAL => 'Plan individual',
            PlanTrabajo::TIPO_MENSUAL => 'Plan mensual',
            default => ucfirst((string) $plan->tipo),
        };

        $responsable = $plan->area?->name ?? $plan->usuario?->name;

        return trim(sprintf('%s · %s · %s', $tipo, $responsable ?? 'Sin responsable', $plan->anio));
    }

    public static function tipoDesdePlan(PlanTrabajo $plan): string
    {
        return $plan->tipo === PlanTrabajo::TIPO_INDIVIDUAL
            ? PlanMes::TIPO_INDIVIDUAL
            : PlanMes::TIPO_MENSUAL;
    }

    /**
     * Valida que el plan seleccionado pueda ser gestionado por el usuario y
     * devuelve el tipo de plan mensual que corresponde.
     */
    public static function resolverTipo(
        PlanTrabajo $plan,
        User $user,
        ?string $tipoPorDefecto = null,
    ): string {
        if ($tipoPorDefecto === PlanMes::TIPO_INDIVIDUAL) {
            abort_unless(
                $user->hasRole('especialista')
                    && $plan->tipo === PlanTrabajo::TIPO_INDIVIDUAL
                    && (string) $plan->usuario_id === (string) $user->getKey(),
                403,
            );

            return PlanMes::TIPO_INDIVIDUAL;
        }

        if ($tipoPorDefecto === PlanMes::TIPO_MENSUAL) {
            abort_unless(in_array($plan->tipo, [
                PlanTrabajo::TIPO_AREA,
                PlanTrabajo::TIPO_ANUAL,
            ], true), 403);
        }

        if ($user->hasRole('especialista')
            && $plan->tipo === PlanTrabajo::TIPO_INDIVIDUAL) {
            abort_unless((string) $plan->usuario_id === (string) $user->getKey(), 403);

            return PlanMes::TIPO_INDIVIDUAL;
        }

        if ($user->hasRole('administrador')) {
            return self::tipoDesdePlan($plan);
        }

        if ($user->hasRole('director')) {
            abort_unless($plan->tipo === PlanTrabajo::TIPO_AREA, 403);
            abort_unless(
                $plan->area_id !== null
                    && in_array($plan->area_id, Area::idsWithDescendants((string) $user->area_id), true),
                403,
            );

            return PlanMes::TIPO_MENSUAL;
        }

        if ($user->hasRole('especialista')) {
            abort_unless(
                $plan->tipo === PlanTrabajo::TIPO_INDIVIDUAL && $plan->usuario_id === $user->id,
                403,
            );

            return PlanMes::TIPO_INDIVIDUAL;
        }

        abort(403);
    }

    public static function puedeGestionar(User $user, PlanMes $plan): bool
    {
        if ($user->hasRole('especialista') && $plan->esIndividual()) {
            return (string) $plan->planTrabajo?->usuario_id === (string) $user->getKey();
        }

        if ($user->hasRole('administrador')) {
            return true;
        }

        if ($user->hasRole('director')) {
            return $plan->tipo === PlanMes::TIPO_MENSUAL
                && $plan->planTrabajo?->area_id !== null
                && in_array(
                    $plan->planTrabajo->area_id,
                    Area::idsWithDescendants((string) $user->area_id),
                    true,
                );
        }

        if ($user->hasRole('especialista')) {
            return $plan->tipo === PlanMes::TIPO_INDIVIDUAL
                && $plan->planTrabajo?->usuario_id === $user->id;
        }

        return false;
    }
}
