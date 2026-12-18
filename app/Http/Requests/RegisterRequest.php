<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class RegisterRequest extends TicketFormRequest
{
    public function rules(): array
    {
        $event = $this->route('event');

        return [
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160'],
            'phone' => ['required', 'regex:/^\+?\d{10,13}$/'],
            'event_class_id' => ['required', Rule::exists('event_classes', 'id')->where('event_id', $event->id)],
            'consent' => ['accepted'],
        ] + $this->ticketRules(true);
    }

    public function messages(): array
    {
        return parent::messages() + [
            'phone.regex' => 'Escribe un teléfono de 10 dígitos.',
            'consent.accepted' => 'Debes aceptar el aviso de privacidad para continuar.',
            'event_class_id.required' => 'Elige la clase a la que quieres entrar.',
        ];
    }
}
