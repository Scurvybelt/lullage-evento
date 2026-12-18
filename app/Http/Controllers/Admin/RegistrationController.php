<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Services\ReviewService;
use App\Services\Verification\TicketVerifier;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RegistrationController extends Controller
{
    public function index(Request $request)
    {
        $query = Registration::query()->with(['event', 'eventClass', 'submission'])->latest('id');
        if ($request->filled('event')) {
            $query->where('event_id', $request->integer('event'));
        }
        if ($request->filled('status') && RegistrationStatus::tryFrom($request->string('status'))) {
            $query->where('status', $request->string('status'));
        }
        if ($q = trim((string) $request->input('q'))) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $q).'%';
            $query->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
        }

        return view('admin.registrations.index', [
            'registrations' => $query->paginate(20)->withQueryString(),
            'events' => Event::orderByDesc('id')->get(),
            'statuses' => RegistrationStatus::cases(),
        ]);
    }

    public function show(Registration $registration)
    {
        $registration->load(['event', 'eventClass', 'submissions', 'histories']);
        $submission = $registration->submissions->last();
        $related = collect($submission?->checks ?? [])->pluck('related_registration_id')->filter()->unique();

        return view('admin.registrations.show', [
            'registration' => $registration,
            'submission' => $submission,
            'related' => Registration::whereIn('id', $related)->get()->keyBy('id'),
            'class' => $registration->eventClass,
            'approved' => $registration->eventClass->approvedCount(),
        ]);
    }

    /** Sirve la foto solo a administradores con sesión. Nunca es pública. */
    public function ticket(Registration $registration)
    {
        $submission = $registration->submissions()->latest('id')->firstOrFail();
        $disk = Storage::disk(config('tickets.disk'));
        abort_unless($disk->exists($submission->path), 404);

        return $disk->response($submission->path, 'ticket-'.$registration->id.'.jpg', [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Robots-Tag' => 'noindex, nofollow',
            'Content-Disposition' => 'inline; filename="ticket-'.$registration->id.'.jpg"',
        ]);
    }

    public function reverify(Registration $registration, TicketVerifier $verifier)
    {
        $submission = $registration->submissions()->latest('id')->firstOrFail();
        $verifier->verify($submission);

        return back()->with('status', 'Filtros ejecutados de nuevo.');
    }

    public function act(Request $request, Registration $registration, string $action, ReviewService $review)
    {
        $reason = $request->input('reason');
        $admin = $request->user();
        try {
            match ($action) {
                'aprobar' => $review->approve($registration, $admin),
                'corregir' => $review->requestCorrection($registration, $admin, $reason),
                'espera' => $review->waitlist($registration, $admin, $reason),
                'rechazar' => $review->reject($registration, $admin, $reason),
                'cancelar' => $review->cancel($registration, $admin, $reason),
            };
        } catch (DomainException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $messages = [
            'aprobar' => 'Aprobado. Se envió el correo con las instrucciones del evento.',
            'corregir' => 'Se pidió la corrección y se envió la liga de reenvío por correo.',
            'espera' => 'Enviado a lista de espera. Se avisó por correo.',
            'rechazar' => 'Rechazado. Se envió el correo con el motivo.',
            'cancelar' => 'Lugar cancelado. Si había lista de espera, pasó el siguiente.',
        ];

        return redirect()->route('admin.registrations.show', $registration)->with('status', $messages[$action]);
    }

    /** CSV de registros aprobados (por evento opcional). */
    public function export(Request $request)
    {
        $query = Registration::with(['event', 'eventClass', 'submission'])
            ->where('status', RegistrationStatus::Aprobado->value)->orderBy('event_id')->orderBy('name');
        if ($request->filled('event')) {
            $query->where('event_id', $request->integer('event'));
        }
        $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v;

        return response()->streamDownload(function () use ($query, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM para que Excel lea bien los acentos
            fputcsv($out, ['Evento', 'Clase', 'Nombre', 'Correo', 'Teléfono', 'Folio', 'Tienda', 'Fecha de compra', 'Total', 'Aprobado el']);
            foreach ($query->cursor() as $r) {
                $s = $r->submission;
                fputcsv($out, array_map($safe, [
                    $r->event->name, $r->eventClass->name, $r->name, $r->email, $r->phone,
                    $s?->folio, $s?->store, $s?->purchase_date?->format('Y-m-d'), $s?->total, $r->approved_at?->format('Y-m-d H:i'),
                ]));
            }
            fclose($out);
        }, 'aprobados-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
