<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'usuario';
    protected $primaryKey = 'id';
    protected $fillable = [
        'nome_completo',
        'email',
        'senha',
        'foto',
    ];

    protected $hidden = [
        'senha',
        'remember_token',
    ];

    protected $casts = [
        // deixe vazio ou só o necessário
    ];

    public function getAuthPassword()
    {
        return $this->senha;
    }
}