@extends('emails.layout')
@section('heading', 'Recibimos tu ticket')
@section('content')
<p style="margin:0 0 14px 0;">Recibimos tu registro para <strong>{{ $event->name }}</strong> (clase: {{ $class->name }}). <strong>Está en revisión.</strong></p>
<p style="margin:0 0 14px 0;">Revisaremos tu ticket y te escribiremos a este correo con la respuesta. No necesitas hacer nada más por ahora.</p>
@endsection
