{{-- Instrucciones y show del evento. $event, $class. Los vacíos muestran [por definir]. --}}
@php($tbd = fn ($v) => filled($v) ? $v : '[por definir]')
<dl class="space-y-4 text-sm">
    <div><dt class="font-semibold">Tu clase</dt><dd class="text-muted">{{ $class->name }}@if ($class->schedule) · {{ $class->schedule }}@endif</dd></div>
    <div><dt class="font-semibold">Fecha</dt><dd class="text-muted">{{ $event->starts_at ? ucfirst($event->starts_at->isoFormat('dddd D [de] MMMM [de] YYYY, h:mm a')) : '[por definir]' }}</dd></div>
    <div><dt class="font-semibold">Lugar</dt><dd class="text-muted">{{ $tbd($event->venue) }}</dd></div>
    <div><dt class="font-semibold">Horario de llegada</dt><dd class="text-muted">{{ $tbd($event->arrival_time) }}</dd></div>
    <div><dt class="font-semibold">Cómo entrar</dt><dd class="whitespace-pre-line text-muted">{{ $tbd($event->how_to_enter) }}</dd></div>
    <div><dt class="font-semibold">Cómo será el show</dt><dd class="whitespace-pre-line text-muted">{{ $tbd($event->show_description) }}</dd></div>
    <div><dt class="font-semibold">Programa</dt><dd class="whitespace-pre-line text-muted">{{ $tbd($event->program) }}</dd></div>
    <div><dt class="font-semibold">Qué llevar</dt><dd class="whitespace-pre-line text-muted">{{ $tbd($event->what_to_bring) }}</dd></div>
    @if (filled($event->instructions))<div><dt class="font-semibold">Instrucciones generales</dt><dd class="whitespace-pre-line text-muted">{{ $event->instructions }}</dd></div>@endif
</dl>
