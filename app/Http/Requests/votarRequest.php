<?php
namespace App\Http\Requests;

class votarRequest extends ApiFormRequest{
    public function rules():array{
        return[
            'participante_id' => 'required|integer|exists:inscripciones,participante_id,jornada_id,' . $this->route('id'),
            'juego_id' => 'required|integer|exists:juegos,id,disponible,1',
        ];
    }
    public function messages()
    {
        return [
            'participante_id.required' => 'El participante es obligatorio',
            'participante_id.integer' => 'El participante id debe ser entero',
            'juego_id.required' => 'El juego es obligatorio',
        ];
    }
}