<?php

namespace App\Filament\Resources\Actividads\Schemas;

use App\Models\Actividad;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;

class ActividadForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(self::components());
    }

    /**
     * @return list<Component>
     */
    public static function components(): array
    {
        return [
            TextInput::make('plan_anual')
                ->label('Plan Anual RHD')
                ->formatStateUsing(fn (mixed $state, ?Actividad $record): ?string => $record?->planTrabajo?->anio !== null
                    ? "Plan Anual RHD {$record->planTrabajo->anio}"
                    : null)
                ->disabled()
                ->dehydrated(false)
                ->visible(fn (?Actividad $record): bool => $record?->plan_trabajo_id !== null),
            TextInput::make('capitulo')
                ->label('Capítulo')
                ->disabled()
                ->dehydrated(false),
            TextInput::make('grupo')
                ->label('Grupo')
                ->disabled()
                ->dehydrated(false),
            TextInput::make('numero_padre')
                ->label('N.º de actividad padre')
                ->formatStateUsing(fn (mixed $state, ?Actividad $record): ?string => $record?->parent?->numero_fuente)
                ->disabled()
                ->dehydrated(false)
                ->visible(fn (?Actividad $record): bool => filled($record?->parent?->numero_fuente)),
            TextInput::make('numero_fuente')
                ->label('N.º / continuación')
                ->maxLength(32),
            Textarea::make('descripcion')
                ->label('Actividad')
                ->required()
                ->rows(4)
                ->maxLength(2000),
            TimePicker::make('hora_inicio')
                ->label('Hora de inicio'),
            TimePicker::make('hora_fin')
                ->label('Hora de fin'),
            TextInput::make('lugar')
                ->label('Lugar')
                ->maxLength(255),
            TagsInput::make('dirige')
                ->label('Dirige')
                ->helperText('Personas que dirigen la actividad (texto libre).')
                ->formatStateUsing(fn (mixed $state): array => self::toTags($state))
                ->dehydrateStateUsing(fn (mixed $state): ?string => self::fromTags($state)),
            TagsInput::make('participantes')
                ->label('Participantes')
                ->helperText('Personas que participan (texto libre).')
                ->formatStateUsing(fn (mixed $state): array => self::toTags($state))
                ->dehydrateStateUsing(fn (mixed $state): ?string => self::fromTags($state)),
            Repeater::make('ocurrencias')
                ->label('Ocurrencias (mes y día)')
                ->relationship()
                ->defaultItems(0)
                ->reorderable(false)
                ->schema([
                    DatePicker::make('fecha_inicio')
                        ->label('Fecha (o inicio del rango)')
                        ->required(),
                    DatePicker::make('fecha_fin')
                        ->label('Fin del rango (opcional)'),
                    TimePicker::make('hora_inicio')
                        ->label('Hora de inicio'),
                    TimePicker::make('hora_fin')
                        ->label('Hora de fin'),
                    TextInput::make('lugar')
                        ->label('Lugar de la ocurrencia')
                        ->maxLength(255),
                ])
                ->columns(3)
                ->itemLabel(fn (array $state): string => trim(sprintf(
                    '%s%s%s',
                    $state['fecha_inicio'] ?? '',
                    isset($state['fecha_fin']) && $state['fecha_fin'] ? " a {$state['fecha_fin']}" : '',
                    isset($state['hora_inicio']) && $state['hora_inicio'] ? " · {$state['hora_inicio']}" : '',
                )) ?: 'Ocurrencia'),
            Select::make('estado')
                ->label('Estado')
                ->options([
                    'pendiente' => 'Pendiente',
                    'cumplida' => 'Cumplida',
                    'incumplida' => 'Incumplida',
                    'suspendida' => 'Suspendida',
                    'pospuesta' => 'Pospuesta',
                ])
                ->default('pendiente')
                ->required(),
        ];
    }

    /**
     * @return list<string>
     */
    private static function toTags(mixed $state): array
    {
        if (is_array($state)) {
            return array_values(array_filter(array_map(
                static fn (mixed $tag): string => trim((string) $tag),
                $state,
            ), static fn (string $tag): bool => $tag !== ''));
        }

        if (! is_string($state) || trim($state) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $state))));
    }

    private static function fromTags(mixed $state): ?string
    {
        if (! is_array($state)) {
            return is_string($state) && trim($state) !== '' ? $state : null;
        }

        $tags = self::toTags($state);

        return $tags === [] ? null : implode(', ', $tags);
    }
}
