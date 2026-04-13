<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TentativaLogin extends Model
{
    protected $table = 'tentativa_login';

    protected $fillable = [
        'email',
        'ip',
        'tentativas',
        'bloqueado_ate',
    ];

    protected $casts = [
        'bloqueado_ate' => 'datetime',
        'tentativas'    => 'integer',
    ];
}
