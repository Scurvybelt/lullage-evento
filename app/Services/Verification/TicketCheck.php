<?php

namespace App\Services\Verification;

use App\Models\TicketSubmission;

interface TicketCheck
{
    public function run(TicketSubmission $submission): CheckResult;
}
