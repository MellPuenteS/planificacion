<?php

namespace App\Filament\Resources\Areas\RelationManagers;

use App\Enums\CategoriaOcupacionalEnum;
use App\Enums\NivelEscolarEnum;
use App\Models\Chumano\Cargo;
use App\Models\Chumano\EscalaSalarial;
use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CargosRelationManager extends RelationManager
{
    protected static string $relationship = 'cargos';

    public function table(Table $table): Table
    {
        $salaryGroups = EscalaSalarial::query()->pluck('name', 'id');

        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Cargo')
                    ->searchable(),
                TextColumn::make('plazas')
                    ->label('Plazas')
                    ->state(fn (Cargo $record): int => $record->pivot->plazas)
                    ->numeric(),
                TextColumn::make('categoria_ocupacional')
                    ->label('Categoría')
                    ->state(fn (Cargo $record): string => $record->pivot->categoria_ocupacional instanceof CategoriaOcupacionalEnum
                        ? $record->pivot->categoria_ocupacional->value
                        : (string) $record->pivot->categoria_ocupacional),
                TextColumn::make('nivel_escolar')
                    ->label('Nivel escolar')
                    ->state(fn (Cargo $record): ?string => $record->pivot->nivel_escolar instanceof NivelEscolarEnum
                        ? $record->pivot->nivel_escolar->value
                        : $record->pivot->nivel_escolar),
                TextColumn::make('escala_salarial_id')
                    ->label('Escala salarial')
                    ->state(fn (Cargo $record): string => $salaryGroups[$record->pivot->escala_salarial_id] ?? ''),
            ])
            ->headerActions([
                AttachAction::make()
                    ->schema(fn (AttachAction $action): array => [
                        $action->getRecordSelect()->label('Cargo')->searchable()->preload(),
                        ...$this->getPivotFields(),
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->schema(fn (): array => $this->getPivotFields()),
                DetachAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
                ]),
            ]);
    }

    /**
     * @return array<int, Component>
     */
    private function getPivotFields(): array
    {
        return [
            TextInput::make('plazas')
                ->label('Plazas')
                ->numeric()
                ->minValue(0)
                ->required(),
            Select::make('categoria_ocupacional')
                ->label('Categoría ocupacional')
                ->options([
                    'DI' => 'DI',
                    'DE' => 'DE',
                    'T' => 'T',
                    'O' => 'O',
                    'S' => 'S',
                ])
                ->required(),
            Select::make('nivel_escolar')
                ->label('Nivel escolar')
                ->options([
                    'NS' => 'Nivel superior',
                    'NMS' => 'Técnico medio',
                    'NM' => 'Noveno grado',
                ])
                ->nullable(),
            Select::make('escala_salarial_id')
                ->label('Grupo de escala salarial')
                ->options(fn (): array => EscalaSalarial::query()
                    ->orderBy('grupo')
                    ->get()
                    ->mapWithKeys(fn (EscalaSalarial $escala): array => [
                        $escala->id => $escala->name,
                    ])
                    ->all())
                ->searchable()
                ->required(),
            Toggle::make('admin')
                ->label('Administrativo'),
        ];
    }
}
