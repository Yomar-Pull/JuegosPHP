<?php

namespace App\Policies;

use App\Models\Jornada;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class JornadaPolicy
{   
    public function organizar(User $user, Jornada $jornada): bool{
        if($user->es_admin||$jornada->participantes()->where('inscripciones.rol', 'organizador')->where('participantes.user_id',$user->id)->exists()){
            return true;
        }
        return false;
    }
    public function puntuar(User $user, Jornada $jornada): bool{
        if ($this->organizar($user, $jornada)) {
            return true;
        }
    return $jornada->participantes()
        ->where('participantes.user_id', $user->id)
        ->where('inscripciones.puede_puntuar', true)
        ->exists();
    }

}
