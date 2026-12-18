@extends('emails.layout')
@section('heading', 'Recibimos tu corrección')
@section('content')
<p style="margin:0 0 14px 0;">Recibimos la corrección de tu registro para <strong>{{ $event->name }}</strong>. Volvió a estar <strong>en revisión</strong>.</p>
<p style="margin:0 0 14px 0;">Te avisaremos por este correo en cuanto tengamos una respuesta.</p>
@endsection
