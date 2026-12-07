<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmPaymentSimulationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'inscripcion' => ['required', 'integer', 'min:1'],
            'cuotas' => ['required', 'array', 'min:1'],
            'cuotas.*' => ['required', 'integer', 'distinct', 'min:1'],
            'fecha_pago' => ['required', 'date_format:Y-m-d'],
            'medio_pago' => ['required', 'in:efectivo,transferencia,deposito'],
            'importe' => ['required', 'numeric', 'gt:0', 'max:999999999.99'],
            'interdeposito' => ['required', 'numeric', 'min:0', 'max:999999999.99'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'cuotas.required' => 'Seleccioná al menos una cuota para imputar el pago.',
            'cuotas.min' => 'Seleccioná al menos una cuota para imputar el pago.',
            'importe.gt' => 'El importe a aplicar debe ser mayor que cero.',
            'medio_pago.in' => 'Elegí un medio de pago válido.',
        ];
    }
}
