<?php

namespace App\Models\Chumano;

use App\AuditableTrait;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['grupo', 'name'])]
#[Table('chumano_escala_salarials')]
class EscalaSalarial extends Model
{
    use AuditableTrait, HasUlids;
}
