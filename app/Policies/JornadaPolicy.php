<?php

namespace App\Policies;

use App\Models\Jornada;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class JornadaPolicy
{   
    public function organizar(User $user, Jornada $jornada): bool
    {
        if($user->es_admin||$jornada->participantes()->where('inscripciones.rol', 'organizador')->where('participantes.user_id',$user->id)->exists()){
            return true;
        }
        return false;
    }

}
