<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * Propiedad para guardar los permisos combinados antes de sincronizar.
     */
    protected array $permisosParaSincronizar = [];

    /**
     * Al crear, combinamos todos los campos virtuales.
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $permisosCombinados = [];

        foreach ($data as $key => $value) {
            if (str_starts_with($key, 'permisos_') && is_array($value)) {
                $permisosCombinados = array_merge($permisosCombinados, $value);
                unset($data[$key]);
            }
        }

        $this->permisosParaSincronizar = array_values(array_unique($permisosCombinados));

        return $data;
    }

    /**
     * Después de crear, sincronizamos los permisos con Spatie.
     */
    protected function afterCreate(): void
    {
        $this->record->syncPermisosEfectivos($this->permisosParaSincronizar, UserForm::nombresPermisosDeLaMatriz());
    }
}
