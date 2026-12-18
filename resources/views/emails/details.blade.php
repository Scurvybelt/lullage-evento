@php($tbd = fn ($v) => filled($v) ? $v : '[por definir]')
@php($row = fn ($label, $value) => '<tr><td style="padding:10px 0;border-top:1px solid #D9D5CC;vertical-align:top;width:38%;font-weight:600;font-size:14px;">'.e($label).'</td><td style="padding:10px 0;border-top:1px solid #D9D5CC;font-size:14px;color:#5B5650;white-space:pre-line;">'.e($value).'</td></tr>')
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 4px 0;">
{!! $row('Tu clase', $class->name.($class->schedule ? ' · '.$class->schedule : '')) !!}
{!! $row('Fecha', $event->starts_at ? ucfirst($event->starts_at->isoFormat('dddd D [de] MMMM [de] YYYY, h:mm a')) : '[por definir]') !!}
{!! $row('Lugar', $tbd($event->venue)) !!}
{!! $row('Horario de llegada', $tbd($event->arrival_time)) !!}
{!! $row('Cómo entrar', $tbd($event->how_to_enter)) !!}
{!! $row('Cómo será el show', $tbd($event->show_description)) !!}
{!! $row('Programa', $tbd($event->program)) !!}
{!! $row('Qué llevar', $tbd($event->what_to_bring)) !!}
@if (filled($event->instructions)){!! $row('Instrucciones generales', $event->instructions) !!}@endif
</table>
