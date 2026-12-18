<?php

namespace App\Http\Requests;

use App\Traits\ApiResponse;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class ApiFormRequest extends FormRequest
{
    use ApiResponse;

    // El mensaje cuando authorize() dice que no. Cada request puede poner el suyo.
    protected string $sinPermiso = 'No tienes permiso para hacer esto';

    protected function failedAuthorization()
    {
        throw new HttpResponseException($this->errorResponse($this->sinPermiso, 403));
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            $this->errorResponse(
                $validator->errors()->first(),
                422,
                $validator->errors()->toArray()
            )
        );
    }
}
