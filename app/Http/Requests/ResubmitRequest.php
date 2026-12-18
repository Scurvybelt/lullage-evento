<?php

namespace App\Http\Requests;

class ResubmitRequest extends TicketFormRequest
{
    public function rules(): array
    {
        return $this->ticketRules(false);
    }
}
