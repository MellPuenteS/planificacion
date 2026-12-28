<?php

namespace App\Filament\Resources\Puntualizacions\RelationManagers;

use App\Models\Actividad;
use App\Models\PlanTrabajo;
use App\Models\Puntualizacion;
use App\Models\User;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PuntualizacionItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Propuesta de actividades que se puntualizan';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Actividad')
                    ->columns(2)
                    ->schema([
                        Select::make('actividad_id')
                            ->label('Actividad del PAA')
                            ->options(fn (): array => $this->actividadOptions())
                            ->searchable()
                            ->preload()
                            ->live()
                            ->afterStateUpdated(function (mixed $state, Set $set): void {
                                $this->prefillDesdeActividad($state, $set);
                            })
                            ->helperText('Al seleccionarla se copian los datos planificados. Puedes ajustarlos.')
                            ->columnSpanFull(),
                        TextInput::make('numero')
                            ->label('No.')
                            ->maxLength(16),
                        TextInput::make('capitulo')
                            ->label('Capítulo')
                            ->maxLength(255),
                        Textarea::make('descripcion')
                            ->label('Actividades')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),

                Section::make('Planificada')
                    ->description('Datos tal como aparecen en el Plan Anual de Actividades.')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('fecha_planificada')
                            ->label('Fecha')
                            ->visible(fn (Get $get): bool => $get('modificacion') !== 'NT'),
                        TimePicker::make('hora_planificada')
                            ->label('Hora')
                            ->seconds(false)
                            ->visible(fn (Get $get): bool => $get('modificacion') !== 'NT'),
                        TextInput::make('lugar_planificado')
                            ->label('Lugar')
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => $get('modificacion') !== 'NT'),
                    ]),

                Section::make('Modificación')
                    ->columns(2)
                    ->schema([
                        Select::make('modificacion')
                            ->label('Modificación (columna 7)')
                            ->options(Puntualizacion::MODIFICACIONES)
                            ->placeholder('Sin cambios')
                            ->live()
                            ->helperText('M: cambia fecha, hora, lugar o participantes. P: se pospone. E: se elimina. NT: no estaba en el PAA.'),
                    ]),

                Section::make('Puntualizada')
                    ->description('Datos con los que finalmente se ejecutará la tarea.')
                    ->columns(2)
                    ->schema([
                        DatePicker::make('fecha_puntualizada')
                            ->label('Fecha')
                            ->visible(fn (Get $get): bool => in_array($get('modificacion'), ['M', 'P', 'NT'], true)),
                        TimePicker::make('hora_puntualizada')
                            ->label('Hora')
                            ->seconds(false)
                            ->visible(fn (Get $get): bool => in_array($get('modificacion'), ['M', 'P', 'NT'], true)),
                        TextInput::make('lugar_puntualizado')
                            ->label('Lugar')
                            ->maxLength(255)
                            ->visible(fn (Get $get): bool => in_array($get('modificacion'), ['M', 'P', 'NT'], true)),
                        TextInput::make('dirigente')
                            ->label('Dirigente')
                            ->maxLength(255)
                            ->helperText('Cargo del dirigente. Un solo dirigente, sin nombres.'),
                        Textarea::make('participantes')
                            ->label('Participantes')
                            ->rows(2)
                            ->helperText('Solo denominación de organizaciones, separadas por comas.')
                            ->columnSpanFull(),
                        Textarea::make('observaciones')
                            ->label('Observaciones')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('descripcion')
            ->defaultSort('orden')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('actividad'))
            ->columns([
                TextColumn::make('id')
                    ->label('Id')
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('numero')
                    ->label('No.')
                    ->placeholder('—'),
                TextColumn::make('descripcion')
                    ->label('Actividades')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('fecha_planificada')
                    ->label('Fecha plan.')
                    ->date('d/m/Y')
                    ->placeholder('—'),
                TextColumn::make('hora_planificada')
                    ->label('Hora plan.')
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? substr($state, 0, 5) : '—')
                    ->placeholder('—'),
                TextColumn::make('lugar_planificado')
                    ->label('Lugar plan.')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('modificacion')
                    ->label('Modificación')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'M' => 'M · Modificada',
                        'P' => 'P · Pospuesta',
                        'E' => 'E · Eliminada',
                        'NT' => 'NT · Nueva',
                        default => 'Sin cambios',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'M' => 'info',
                        'P' => 'warning',
                        'E' => 'danger',
                        'NT' => 'success',
                        default => 'gray',
                    }),
                TextColumn::make('fecha_puntualizada')
                    ->label('Fecha punt.')
                    ->date('d/m/Y')
                    ->placeholder('—'),
                TextColumn::make('hora_puntualizada')
                    ->label('Hora punt.')
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? substr($state, 0, 5) : '—')
                    ->placeholder('—'),
                TextColumn::make('lugar_puntualizado')
                    ->label('Lugar punt.')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('dirigente')
                    ->label('Dirigente')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('participantes')
                    ->label('Participantes')
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Agregar actividad'),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    DeleteAction::make(),
                ])
                    ->label('Acciones')
                    ->icon('heroicon-o-ellipsis-vertical')
                    ->color('gray'),
            ]);
    }

    /**
     * @return array<string, string>
     */
    private function actividadOptions(): array
    {
        $puntualizacion = $this->getOwnerRecord();

        if (! $puntualizacion instanceof Puntualizacion) {
            return [];
        }

        $plan = $this->planAnual($puntualizacion);

        if (! $plan instanceof PlanTrabajo) {
            return [];
        }

        return Actividad::query()
            ->where('plan_trabajo_id', $plan->id)
            ->whereNotIn('nivel', ['capitulo', 'grupo'])
            ->orderBy('orden')
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (Actividad $actividad): array => [
                $actividad->id => trim(($actividad->numero_fuente ? $actividad->numero_fuente.'. ' : '').$actividad->descripcion),
            ])
            ->all();
    }

    private function prefillDesdeActividad(mixed $state, Set $set): void
    {
        if (blank($state)) {
            return;
        }

        $actividad = Actividad::query()
            ->with('ocurrencias')
            ->find($state);

        if (! $actividad instanceof Actividad) {
            return;
        }

        $puntualizacion = $this->getOwnerRecord();
        $mes = $puntualizacion instanceof Puntualizacion ? $puntualizacion->mes : null;

        $ocurrencia = $actividad->ocurrencias
            ->first(fn ($ocurrencia): bool => $mes === null
                || $ocurrencia->fecha_inicio?->month === $mes);

        $set('numero', $actividad->numero_fuente);
        $set('capitulo', $actividad->capitulo);
        $set('descripcion', $actividad->descripcion);
        $set('fecha_planificada', ($ocurrencia?->fecha_inicio ?? $actividad->fecha_inicio)?->toDateString());
        $set('hora_planificada', $ocurrencia?->hora_inicio ?? $actividad->hora_inicio ?? $actividad->hora);
        $set('lugar_planificado', $ocurrencia?->lugar ?? $actividad->lugar);
        $set('dirigente', $actividad->dirige);
        $set('participantes', $actividad->participantes);
    }

    private function planAnual(Puntualizacion $puntualizacion): ?PlanTrabajo
    {
        if ($puntualizacion->plan_trabajo_id !== null) {
            return $puntualizacion->planTrabajo;
        }

        return PlanTrabajo::query()
            ->where('tipo', PlanTrabajo::TIPO_GENERAL)
            ->where('anio', $puntualizacion->anio)
            ->first();
    }

    protected function canCreate(): bool
    {
        $user = auth()->user();
        $puntualizacion = $this->getOwnerRecord();

        return $user instanceof User
            && $puntualizacion instanceof Puntualizacion
            && $puntualizacion->estado !== Puntualizacion::ESTADO_CERRADA
            && $this->puedeGestionar($user, $puntualizacion);
    }

    protected function canEdit(Model $record): bool
    {
        $user = auth()->user();
        $puntualizacion = $this->getOwnerRecord();

        return $user instanceof User
            && $puntualizacion instanceof Puntualizacion
            && $puntualizacion->estado !== Puntualizacion::ESTADO_CERRADA
            && $this->puedeGestionar($user, $puntualizacion);
    }

    protected function canDelete(Model $record): bool
    {
        return $this->canEdit($record);
    }

    private function puedeGestionar(User $user, Puntualizacion $puntualizacion): bool
    {
        return $user->hasAnyRole(['administrador', 'director']);
    }
}
