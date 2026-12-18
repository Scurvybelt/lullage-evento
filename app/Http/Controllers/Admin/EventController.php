<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\TicketSubmission;
use App\Models\ValidFolio;
use App\Services\ReviewService;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    public function index()
    {
        return view('admin.events.index', [
            'events' => Event::withCount(['registrations', 'validFolios'])->with('classes')->orderByDesc('id')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.events.form', ['event' => new Event(['min_amount' => 1200, 'is_active' => true]), 'classes' => []]);
    }

    public function store(Request $request, ReviewService $review)
    {
        $event = DB::transaction(function () use ($request, $review) {
            $event = Event::create($this->validated($request));
            $this->syncClasses($event, $request, $review);

            return $event;
        });

        return redirect()->route('admin.events.edit', $event)->with('status', 'Evento creado. Ya puedes compartir su liga o su QR.');
    }

    public function edit(Event $event)
    {
        return view('admin.events.form', [
            'event' => $event,
            'classes' => $event->classes->map->only(['id', 'name', 'schedule', 'capacity', 'description'])->values()->all(),
        ]);
    }

    public function update(Request $request, Event $event, ReviewService $review)
    {
        DB::transaction(function () use ($request, $event, $review) {
            $event->update($this->validated($request));
            $this->syncClasses($event, $request, $review);
        });

        return redirect()->route('admin.events.edit', $event)->with('status', 'Evento guardado.');
    }

    public function qr(Request $request, Event $event)
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(480, 2), new SvgImageBackEnd)))->writeString($event->publicUrl());
        if ($request->boolean('descargar')) {
            return response($svg, 200, [
                'Content-Type' => 'image/svg+xml',
                'Content-Disposition' => 'attachment; filename="qr-'.Str::slug($event->name).'.svg"',
            ]);
        }

        return view('admin.events.qr', ['event' => $event, 'svg' => $svg]);
    }

    /** CSV de folios válidos: folio[,total[,tienda[,fecha]]]. */
    public function importFolios(Request $request, Event $event)
    {
        $request->validate(['csv' => ['required', 'file', 'max:5120', 'mimes:csv,txt'], 'replace' => ['nullable', 'boolean']]);
        $handle = fopen($request->file('csv')->getRealPath(), 'r');
        $first = fgets($handle);
        $delimiter = substr_count((string) $first, ';') > substr_count((string) $first, ',') ? ';' : ',';
        rewind($handle);

        $rows = [];
        while (($cols = fgetcsv($handle, 0, $delimiter)) !== false) {
            $folio = TicketSubmission::normalizeFolio(preg_replace('/^\xEF\xBB\xBF/', '', (string) ($cols[0] ?? '')));
            if ($folio === '' || in_array(mb_strtolower($folio), ['folio', 'ticket'], true)) {
                continue;
            }
            $total = isset($cols[1]) && is_numeric(str_replace([',', '$', ' '], '', $cols[1])) ? (float) str_replace([',', '$', ' '], '', $cols[1]) : null;
            $rows[$folio] = [
                'event_id' => $event->id, 'folio_normalized' => $folio, 'total' => $total,
                'store' => isset($cols[2]) && $cols[2] !== '' ? mb_substr($cols[2], 0, 120) : null,
                'created_at' => now(), 'updated_at' => now(),
            ];
        }
        fclose($handle);
        if (! $rows) {
            throw ValidationException::withMessages(['csv' => 'No se encontraron folios en el archivo.']);
        }

        DB::transaction(function () use ($request, $event, $rows) {
            if ($request->boolean('replace')) {
                ValidFolio::where('event_id', $event->id)->delete();
            }
            foreach (array_chunk(array_values($rows), 500) as $chunk) {
                ValidFolio::upsert($chunk, ['event_id', 'folio_normalized'], ['total', 'store', 'updated_at']);
            }
        });

        return back()->with('status', count($rows).' folio(s) importado(s).');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'starts_at' => ['nullable', 'date'],
            'venue' => ['nullable', 'string', 'max:255'],
            'min_amount' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'resubmit_deadline' => ['nullable', 'date'],
            'is_active' => ['nullable', 'boolean'],
            'arrival_time' => ['nullable', 'string', 'max:255'],
            'how_to_enter' => ['nullable', 'string', 'max:3000'],
            'show_description' => ['nullable', 'string', 'max:5000'],
            'program' => ['nullable', 'string', 'max:5000'],
            'what_to_bring' => ['nullable', 'string', 'max:3000'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'classes' => ['required', 'array', 'min:1', 'max:20'],
            'classes.*.id' => ['nullable', 'integer'],
            'classes.*.name' => ['required', 'string', 'max:160'],
            'classes.*.schedule' => ['nullable', 'string', 'max:160'],
            'classes.*.capacity' => ['required', 'integer', 'min:0', 'max:100000'],
            'classes.*.description' => ['nullable', 'string', 'max:1000'],
        ], [
            'classes.required' => 'Agrega al menos una clase.',
            'classes.*.name.required' => 'Cada clase necesita un nombre.',
            'classes.*.capacity.required' => 'Cada clase necesita un cupo.',
        ], ['name' => 'nombre', 'min_amount' => 'monto mínimo']);

        $data['is_active'] = $request->boolean('is_active');
        unset($data['classes']);

        return $data;
    }

    private function syncClasses(Event $event, Request $request, ReviewService $review): void
    {
        $keep = [];
        foreach ($request->input('classes', []) as $row) {
            $attrs = [
                'name' => $row['name'], 'schedule' => $row['schedule'] ?? null,
                'capacity' => (int) $row['capacity'], 'description' => $row['description'] ?? null,
            ];
            $class = ! empty($row['id']) ? $event->classes()->whereKey($row['id'])->first() : null;
            if ($class) {
                $class->update($attrs);
            } else {
                $class = $event->classes()->create($attrs);
            }
            $keep[] = $class->id;
        }

        foreach ($event->classes()->whereNotIn('id', $keep)->get() as $removed) {
            if ($removed->registrations()->exists()) {
                throw ValidationException::withMessages(['classes' => "No se puede quitar «{$removed->name}» porque ya tiene registros. Pon su cupo en 0 si ya no quieres recibir más."]);
            }
            $removed->delete();
        }

        // Si subió el cupo, quien esté en lista de espera pasa automáticamente.
        DB::afterCommit(function () use ($event, $review) {
            foreach ($event->classes()->get() as $class) {
                $review->promoteWaitlist($class);
            }
        });
    }
}
