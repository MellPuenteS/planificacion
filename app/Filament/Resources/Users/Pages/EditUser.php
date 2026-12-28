<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /**
     * Propiedad para guardar los permisos combinados antes de sincronizar.
     */
    protected array $permisosParaSincronizar = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    /**
     * Al abrir el formulario, distribuimos los permisos efectivos actuales
     * (rol menos revocados) en cada pestaña y módulo del formulario.
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $permisosUsuario = $this->record->getAllPermissions()->pluck('name')->toArray();

        foreach (UserForm::matrizPermisos() as $accion => $config) {
            foreach ($config['modulos'] as $modulo => $info) {
                $data["permisos_{$accion}_{$modulo}"] = array_values(
                    array_intersect($permisosUsuario, $info['permisos'])
                );
            }
        }

        return $data;
    }

    /**
     * Al guardar, combinamos todos los campos virtuales
     * (permisos_ver_X, permisos_crear_Y, etc.) en un solo array.
     */
    protected function mutateFormDataBeforeSave(array $data): array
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
     * Después de guardar, sincronizamos los permisos con Spatie.
     */
    protected function afterSave(): void
    {
        $this->record->syncPermisosEfectivos($this->permisosParaSincronizar, UserForm::nombresPermisosDeLaMatriz());
    }
}
