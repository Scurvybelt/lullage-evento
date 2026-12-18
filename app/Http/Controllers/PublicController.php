<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\ResubmitRequest;
use App\Models\Event;
use App\Models\Registration;
use App\Services\RegistrationService;
use App\Support\AntiSpam;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PublicController extends Controller
{
    public function home()
    {
        return view('public.welcome', ['events' => Event::where('is_active', true)->orderBy('starts_at')->get()]);
    }

    public function privacy()
    {
        return view('public.privacy');
    }

    public function show(Event $event)
    {
        $event->load('classes');
        if (! $event->is_active || $event->classes->isEmpty()) {
            return response()->view('public.closed', ['event' => $event], 403);
        }

        return view('public.register', ['event' => $event, 'formToken' => AntiSpam::token()]);
    }

    public function store(RegisterRequest $request, Event $event, RegistrationService $service): RedirectResponse
    {
        abort_unless($event->is_active, 403);

        $registration = $service->register($event, $request->safe()->except(['ticket', 'consent']) + [
            'event_class_id' => (int) $request->input('event_class_id'),
        ], $request->file('ticket'));

        return redirect()->route('registration.received', $registration->access_token);
    }

    public function received(string $accessToken)
    {
        return view('public.received', ['registration' => $this->findByAccessToken($accessToken)]);
    }

    public function status(string $accessToken)
    {
        $registration = $this->findByAccessToken($accessToken);
        $position = null;
        if ($registration->status === RegistrationStatus::ListaDeEspera) {
            $position = 1 + Registration::where('event_class_id', $registration->event_class_id)
                ->where('status', RegistrationStatus::ListaDeEspera->value)
                ->where(fn ($q) => $q->where('waitlisted_at', '<', $registration->waitlisted_at)
                    ->orWhere(fn ($q) => $q->where('waitlisted_at', $registration->waitlisted_at)->where('id', '<', $registration->id)))
                ->count();
        }

        return view('public.status', compact('registration', 'position'));
    }

    public function resubmitForm(string $token)
    {
        $registration = $this->findByResubmitToken($token);
        if ($response = $this->resubmitUnavailable($registration)) {
            return $response;
        }

        return view('public.resubmit', ['registration' => $registration->load('submission'), 'token' => $token, 'formToken' => AntiSpam::token()]);
    }

    public function resubmitStore(ResubmitRequest $request, string $token, RegistrationService $service): RedirectResponse
    {
        $registration = $this->findByResubmitToken($token);
        if ($this->resubmitUnavailable($registration)) {
            throw ValidationException::withMessages(['ticket' => 'Esta liga ya no es válida.']);
        }
        $service->resubmit($registration, $request->safe()->except(['ticket']), $request->file('ticket'));

        return redirect()->route('registration.received', $registration->access_token);
    }

    private function findByAccessToken(string $token): Registration
    {
        $registration = Registration::where('access_token', $token)->with('event', 'eventClass')->firstOrFail();
        abort_if($registration->access_expires_at && $registration->access_expires_at->isPast(), 410, 'Esta liga venció.');

        return $registration;
    }

    private function findByResubmitToken(string $token): Registration
    {
        return Registration::where('resubmit_token', $token)->with('event', 'eventClass')->firstOrFail();
    }

    private function resubmitUnavailable(Registration $registration)
    {
        if ($registration->canResubmit()) {
            return null;
        }

        return response()->view('public.expired', [
            'title' => 'Ya no es posible reenviar',
            'message' => 'La liga venció, ya usaste tus reenvíos o terminó la fecha límite del evento.',
        ], 410);
    }
}
