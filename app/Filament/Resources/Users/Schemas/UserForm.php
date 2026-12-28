<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Area;
use App\Models\User;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(2)->schema([
                    TextInput::make('name')
                        ->label('Nombre')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label('Correo electrónico')
                        ->email()
                        ->required()
                        ->unique(ignoreRecord: true),
                    Select::make('area_id')
                        ->label('Área')
                        ->options(fn (): array => Area::options())
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Select::make('cargo_id')
                        ->label('Cargo')
                        ->relationship('cargo', 'name')
                        ->searchable()
                        ->preload()
                        ->nullable(),
                    Toggle::make('es_miembro_consejo')
                        ->label('Miembro del Consejo de Dirección')
                        ->helperText('Si está activo, este usuario se considera miembro nato del Consejo de Dirección.')
                        ->default(false)
                        ->columnSpanFull(),
                ]),

                Grid::make(2)->schema([
                    TextInput::make('password')
                        ->label('Contraseña')
                        ->password()
                        ->revealable()
                        ->required(fn (string $context): bool => $context === 'create')
                        ->nullable()
                        ->saved(fn (?string $state): bool => filled($state))
                        ->helperText(fn (string $context): ?string => $context === 'edit'
                            ? 'Déjala en blanco para conservar la contraseña actual.'
                            : null),

                    Select::make('roles')
                        ->label('Rol en el sistema')
                        ->relationship('roles', 'name')
                        ->multiple()
                        ->maxItems(1)
                        ->preload()
                        ->required()
                        ->options(function (?Model $record) {
                            $user = auth()->user();
                            $roles = Role::all();

                            if (! $user->hasRole('administrador')) {
                                return $roles->whereNotIn('name', ['especialista_principal'])->pluck('name', 'id');
                            }

                            return $roles->pluck('name', 'id');
                        })
                        ->live()
                        ->afterStateUpdated(function (?array $state, Set $set): void {
                            self::preseleccionarPermisosDelRol($state ?? [], $set);
                        })
                        ->rules([
                            fn (?Model $record): \Closure => function (string $attribute, $value, \Closure $fail) use ($record) {
                                $idsRoles = array_filter((array) $value);
                                $nombresRoles = Role::query()->whereIn('id', $idsRoles)->pluck('name');

                                if ($nombresRoles->contains('especialista_principal')) {
                                    $existe = User::existeEspecialistaPrincipal($record?->id);
                                    if ($existe) {
                                        $fail('Operación denegada: Ya existe un Especialista Principal en la empresa. Solo puede haber uno.');
                                    }
                                }
                            },
                        ]),
                ]),

                Tabs::make('Permisos')
                    ->columnSpanFull()
                    ->tabs(self::tabsPermisos()),
            ]);
    }

    public static function preseleccionarPermisosDelRol(array $idsRoles, Set $set): void
    {
        $nombres = self::permisosDeRoles($idsRoles);

        foreach (self::matrizPermisos() as $accion => $config) {
            foreach ($config['modulos'] as $modulo => $info) {
                $set(
                    "permisos_{$accion}_{$modulo}",
                    array_values(array_intersect($nombres, $info['permisos'])),
                );
            }
        }
    }

    public static function permisosDeRoles(array $idsRoles): array
    {
        return Role::query()
            ->whereIn('id', array_filter($idsRoles))
            ->with('permissions')
            ->get()
            ->flatMap(fn (Role $rol) => $rol->permissions->pluck('name'))
            ->unique()
            ->values()
            ->all();
    }

    public static function nombresPermisosDeLaMatriz(): array
    {
        return collect(self::matrizPermisos())
            ->flatMap(fn (array $config): array => collect($config['modulos'])
                ->flatMap(fn (array $modulo): array => $modulo['permisos'])
                ->all())
            ->unique()
            ->values()
            ->all();
    }

    public static function matrizPermisos(): array
    {
        return [
            'ver' => [
                'label' => '👁 Ver',
                'modulos' => [
                    'planificacion' => ['label' => '📋 Planificación', 'permisos' => [
                        'view_any_plan_trabajo', 'view_plan_trabajo',
                        'view_any_actividad', 'view_actividad',
                        'view_any_actividad_candidata', 'view_actividad_candidata',
                        'view_any_objetivo', 'view_objetivo',
                    ]],
                    'documentos' => ['label' => '📄 Documentos', 'permisos' => [
                        'view_any_documento_planificacion', 'view_documento_planificacion',
                    ]],
                    'consejo' => ['label' => '🏛 Consejo de Dirección', 'permisos' => [
                        'view_any_consejo_direccion', 'view_consejo_direccion',
                        'view_any_acuerdo', 'view_acuerdo',
                        'view_any_plan_tema', 'view_plan_tema',
                    ]],
                    'administracion' => ['label' => '⚙️ Administración', 'permisos' => [
                        'view_any_user', 'view_user',
                        'view_any_area', 'view_area',
                        'view_any_cargo', 'view_cargo',
                    ]],
                    'sistema' => ['label' => '🔔 Sistema', 'permisos' => [
                        'view_any_notificacion', 'view_notificacion',
                    ]],
                ],
            ],
            'crear' => [
                'label' => '➕ Crear',
                'modulos' => [
                    'planificacion' => ['label' => '📋 Planificación', 'permisos' => [
                        'create_plan_trabajo', 'create_actividad',
                        'create_actividad_candidata', 'create_objetivo',
                    ]],
                    'documentos' => ['label' => '📄 Documentos', 'permisos' => [
                        'create_documento_planificacion',
                    ]],
                    'consejo' => ['label' => '🏛 Consejo de Dirección', 'permisos' => [
                        'create_consejo_direccion', 'create_acuerdo', 'create_plan_tema',
                    ]],
                    'administracion' => ['label' => '⚙️ Administración', 'permisos' => [
                        'create_user', 'create_area', 'create_cargo',
                    ]],
                    'sistema' => ['label' => '🔔 Sistema', 'permisos' => [
                        'create_notificacion',
                    ]],
                ],
            ],
            'editar' => [
                'label' => '✏️ Editar',
                'modulos' => [
                    'planificacion' => ['label' => '📋 Planificación', 'permisos' => [
                        'update_plan_trabajo', 'update_actividad',
                        'update_actividad_candidata', 'update_objetivo',
                    ]],
                    'documentos' => ['label' => '📄 Documentos', 'permisos' => [
                        'update_documento_planificacion',
                    ]],
                    'consejo' => ['label' => '🏛 Consejo de Dirección', 'permisos' => [
                        'update_consejo_direccion', 'update_acuerdo', 'update_plan_tema',
                    ]],
                    'administracion' => ['label' => '⚙️ Administración', 'permisos' => [
                        'update_user', 'update_area', 'update_cargo',
                    ]],
                    'sistema' => ['label' => '🔔 Sistema', 'permisos' => [
                        'update_notificacion',
                    ]],
                ],
            ],
            'eliminar' => [
                'label' => '🗑 Eliminar',
                'modulos' => [
                    'planificacion' => ['label' => '📋 Planificación', 'permisos' => [
                        'delete_plan_trabajo', 'delete_actividad',
                        'delete_actividad_candidata', 'delete_objetivo',
                    ]],
                    'documentos' => ['label' => '📄 Documentos', 'permisos' => [
                        'delete_documento_planificacion',
                    ]],
                    'consejo' => ['label' => '🏛 Consejo de Dirección', 'permisos' => [
                        'delete_consejo_direccion', 'delete_acuerdo', 'delete_plan_tema',
                    ]],
                    'administracion' => ['label' => '⚙️ Administración', 'permisos' => [
                        'delete_user', 'delete_area', 'delete_cargo',
                    ]],
                    'sistema' => ['label' => '🔔 Sistema', 'permisos' => [
                        'delete_notificacion',
                    ]],
                ],
            ],
            'especiales' => [
                'label' => '⭐ Especiales',
                'modulos' => [
                    'asignaciones' => ['label' => '📤 Asignación entre áreas', 'permisos' => [
                        'asignar_actividades_otras_areas',
                    ]],
                ],
            ],
        ];
    }

    private static function tabsPermisos(): array
    {
        $tabs = [];

        foreach (self::matrizPermisos() as $accion => $config) {
            $tabs[] = Tab::make($config['label'])
                ->schema([
                    Grid::make(2)->schema(
                        collect($config['modulos'])->map(
                            fn ($modulo, $moduloKey) => Section::make($modulo['label'])
                                ->schema([
                                    CheckboxList::make("permisos_{$accion}_{$moduloKey}")
                                        ->hiddenLabel()
                                        ->options(self::opcionesPermisos($modulo['permisos']))
                                        ->columns(1)
                                        ->bulkToggleable(),
                                ])
                        )->values()->all()
                    ),
                ]);
        }

        return $tabs;
    }

    private static function opcionesPermisos(array $nombres): array
    {
        return Permission::whereIn('name', $nombres)
            ->get()
            ->mapWithKeys(fn (Permission $p) => [$p->name => self::traducirPermiso($p->name)])
            ->toArray();
    }

    private static function traducirPermiso(string $nombre): string
    {
        return match ($nombre) {
            'view_any_plan_trabajo' => 'Ver planes de trabajo',
            'view_plan_trabajo' => 'Ver detalle del plan',
            'view_any_actividad' => 'Ver actividades',
            'view_actividad' => 'Ver detalle de actividad',
            'view_any_actividad_candidata' => 'Ver candidatas',
            'view_actividad_candidata' => 'Ver detalle de candidata',
            'view_any_objetivo' => 'Ver objetivos',
            'view_objetivo' => 'Ver detalle de objetivo',
            'view_any_documento_planificacion' => 'Ver documentos',
            'view_documento_planificacion' => 'Ver detalle de documento',
            'view_any_consejo_direccion' => 'Ver consejos',
            'view_consejo_direccion' => 'Ver detalle de consejo',
            'view_any_acuerdo' => 'Ver acuerdos',
            'view_acuerdo' => 'Ver detalle de acuerdo',
            'view_any_plan_tema' => 'Ver temas de agenda',
            'view_plan_tema' => 'Ver detalle de tema',
            'view_any_user' => 'Ver usuarios',
            'view_user' => 'Ver detalle de usuario',
            'view_any_area' => 'Ver áreas',
            'view_area' => 'Ver detalle de área',
            'view_any_cargo' => 'Ver cargos',
            'view_cargo' => 'Ver detalle de cargo',
            'view_any_notificacion' => 'Ver notificaciones',
            'view_notificacion' => 'Ver detalle de notificación',
            'create_plan_trabajo' => 'Crear planes',
            'create_actividad' => 'Crear actividades',
            'create_actividad_candidata' => 'Crear candidatas',
            'create_objetivo' => 'Crear objetivos',
            'create_documento_planificacion' => 'Subir documentos',
            'create_consejo_direccion' => 'Crear consejos',
            'create_acuerdo' => 'Crear acuerdos',
            'create_plan_tema' => 'Crear temas',
            'create_user' => 'Crear usuarios',
            'create_area' => 'Crear áreas',
            'create_cargo' => 'Crear cargos',
            'create_notificacion' => 'Crear notificaciones',
            'update_plan_trabajo' => 'Editar planes',
            'update_actividad' => 'Editar actividades',
            'update_actividad_candidata' => 'Revisar/aprobar candidatas',
            'update_objetivo' => 'Editar objetivos',
            'update_documento_planificacion' => 'Editar documentos',
            'update_consejo_direccion' => 'Editar consejos',
            'update_acuerdo' => 'Editar acuerdos',
            'update_plan_tema' => 'Editar temas',
            'update_user' => 'Editar usuarios',
            'update_area' => 'Editar áreas',
            'update_cargo' => 'Editar cargos',
            'update_notificacion' => 'Editar notificaciones',
            'delete_plan_trabajo' => 'Eliminar planes',
            'delete_actividad' => 'Eliminar actividades',
            'delete_actividad_candidata' => 'Eliminar candidatas',
            'delete_objetivo' => 'Eliminar objetivos',
            'delete_documento_planificacion' => 'Eliminar documentos',
            'delete_consejo_direccion' => 'Eliminar consejos',
            'delete_acuerdo' => 'Eliminar acuerdos',
            'delete_plan_tema' => 'Eliminar temas',
            'delete_user' => 'Eliminar usuarios',
            'delete_area' => 'Eliminar áreas',
            'delete_cargo' => 'Eliminar cargos',
            'delete_notificacion' => 'Eliminar notificaciones',
            'asignar_actividades_otras_areas' => '⭐ Asignar a otras áreas (solicitudes)',
            default => ucwords(str_replace('_', ' ', $nombre)),
        };
    }
}