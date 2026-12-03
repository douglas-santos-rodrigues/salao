<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    protected $table = 'usuarios';

    public const CREATED_AT = 'criado_em';

    public const UPDATED_AT = null;

    protected $hidden = ['senha_hash'];

    protected $authPasswordName = 'senha_hash';

    protected function casts(): array
    {
        return ['ativo' => 'boolean', 'troca_senha_obrigatoria' => 'boolean'];
    }
}
