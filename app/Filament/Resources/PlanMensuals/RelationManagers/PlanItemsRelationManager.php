<?php

namespace App\Filament\Resources\PlanMensuals\RelationManagers;

use App\Filament\Resources\PlanMensuals\Schemas\PlanMensualForm;
use App\Models\PlanItem;
use App\Models\PlanMes;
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
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class PlanItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Actividades del mes';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Actividad')
                    ->columns(2)
                    ->schema([
                        TextInput::make('numero')
                            ->label('No.')
                            ->maxLength(16),
                        DatePicker::make('fecha')
                            ->label('Fecha')
                            ->required(),
                        Textarea::make('descripcion')
                            ->label('Actividad')
                            ->required()
                            ->rows(3)
                            ->columnSpanFull(),
                        TimePicker::make('hora_inicio')
                            ->label('Hora de inicio')
                            ->seconds(false),
                        TimePicker::make('hora_fin')
                            ->label('Hora de fin')
                            ->seconds(false),
                        TextInput::make('lugar')
                            ->label('Lugar')
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),

                Section::make('Dirigente y participantes')
                    ->columns(2)
                    ->schema([
                        TextInput::make('dirige')
                            ->label('Dirige')
                            ->maxLength(255)
                            ->helperText('Cargo del dirigente. No se permiten nombres.'),
                        Textarea::make('participantes')
                            ->label('Participantes')
                            ->rows(2)
                            ->helperText('Organizaciones separadas por comas. La primera es la que genera la tarea.'),
                        Select::make('objetivo_id')
                            ->label('Tarea principal relacionada')
                            ->options(fn (): array => $this->objetivoOptions())
                            ->searchable()
                            ->placeholder('Sin relación'),
                    ]),

                Section::make('Cumplimiento')
                    ->columns(3)
                    ->schema([
                        Select::make('estado')
                            ->label('Estado')
                            ->options(PlanItem::ESTADOS)
                            ->default(PlanItem::ESTADO_PENDIENTE)
                            ->required(),
                        Toggle::make('es_nueva')
                            ->label('Nueva tarea (extraplan)')
                            ->helperText('Se informa aparte en el reporte cuantitativo.'),
                        Toggle::make('es_titular')
                            ->label('Tarea titular'),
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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('objetivo'))
            ->defaultSort('fecha')
            ->columns([
                TextColumn::make('numero')
                    ->label('No.')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('descripcion')
                    ->label('Actividad')
                    ->searchable()
                    ->wrap(),
                TextColumn::make('fecha')
                    ->label('Fecha')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('hora_inicio')
                    ->label('Hora')
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? substr($state, 0, 5) : '—')
                    ->placeholder('—'),
                TextColumn::make('lugar')
                    ->label('Lugar')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('dirige')
                    ->label('Dirige')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('participantes')
                    ->label('Participantes')
                    ->limit(40)
                    ->placeholder('—')
                    ->toggleable(),
                IconColumn::make('es_nueva')
                    ->label('Extraplan')
                    ->boolean()
                    ->toggleable(),
                TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => PlanItem::ESTADOS[$state] ?? ucfirst($state))
                    ->color(fn (string $state): string => match ($state) {
                        PlanItem::ESTADO_CUMPLIDA => 'success',
                        PlanItem::ESTADO_INCUMPLIDA => 'danger',
                        PlanItem::ESTADO_SUSPENDIDA, PlanItem::ESTADO_POSPUESTA => 'warning',
                        PlanItem::ESTADO_CANCELADA => 'gray',
                        default => 'info',
                    }),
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
    private function objetivoOptions(): array
    {
        $plan = $this->getOwnerRecord();

        if (! $plan instanceof PlanMes) {
            return [];
        }

        return $plan->objetivos()
            ->pluck('descripcion', 'id')
            ->filter(fn (mixed $descripcion): bool => filled($descripcion))
            ->all();
    }

    protected function canCreate(): bool
    {
        $user = auth()->user();
        $plan = $this->getOwnerRecord();

        return $user instanceof User
            && $plan instanceof PlanMes
            && PlanMensualForm::puedeGestionar($user, $plan);
    }

    protected function canEdit(Model $record): bool
    {
        $user = auth()->user();
        $plan = $this->getOwnerRecord();

        return $user instanceof User
            && $plan instanceof PlanMes
            && PlanMensualForm::puedeGestionar($user, $plan);
    }

    protected function canDelete(Model $record): bool
    {
        return $this->canEdit($record);
    }
}
