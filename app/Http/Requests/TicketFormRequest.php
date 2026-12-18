<?php

namespace App\Http\Requests;

use App\Support\AntiSpam;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Reglas compartidas por el registro y el reenvío. */
abstract class TicketFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $total = (string) $this->input('total', '');
        $clean = preg_replace('/[\s$,]/', '', $total);
        $this->merge([
            'total' => is_numeric($clean) ? $clean : $total,
            'phone' => preg_replace('/[\s()\-.]/', '', (string) $this->input('phone', '')),
        ]);
    }

    protected function ticketRules(bool $photoRequired): array
    {
        return [
            'folio' => ['required', 'string', 'max:60'],
            'store' => ['required', 'string', 'max:120'],
            'purchase_date' => ['required', 'date', 'before_or_equal:today', 'after:'.now()->subYear()->toDateString()],
            'total' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'ticket' => [$photoRequired ? 'required' : 'nullable', 'file', 'max:'.config('tickets.max_kb'), 'mimetypes:'.implode(',', config('tickets.mimes'))],
        ];
    }

    public function messages(): array
    {
        return [
            'ticket.max' => 'La foto pesa más de '.(int) (config('tickets.max_kb') / 1024).' MB.',
            'ticket.mimetypes' => 'La foto debe ser JPG, PNG o WEBP.',
            'ticket.uploaded' => 'No se pudo subir la foto (puede ser demasiado pesada). Prueba con una de menor tamaño.',
            'purchase_date.after' => 'La fecha de compra debe ser de los últimos 12 meses.',
            'purchase_date.before_or_equal' => 'La fecha de compra no puede ser futura.',
            'total.numeric' => 'Escribe el total como número, por ejemplo 1500.00.',
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'nombre', 'email' => 'correo', 'phone' => 'teléfono', 'folio' => 'folio', 'store' => 'tienda',
            'purchase_date' => 'fecha de compra', 'total' => 'total', 'ticket' => 'foto del ticket', 'event_class_id' => 'clase',
            'consent' => 'aviso de privacidad',
        ];
    }

    protected function passedValidation(): void
    {
        if ($error = AntiSpam::check($this)) {
            $this->failValidator($error);
        }
    }

    private function failValidator(string $message): never
    {
        throw \Illuminate\Validation\ValidationException::withMessages(['captcha' => $message]);
    }
}
