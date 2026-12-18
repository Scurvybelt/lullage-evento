@extends('emails.layout')
@section('heading', 'Estás en la lista de espera')
@section('content')
<p style="margin:0 0 14px 0;">Tu ticket para <strong>{{ $event->name }}</strong> es válido, pero el cupo de tu clase ({{ $class->name }}) ya está lleno. Te pusimos en la <strong>lista de espera</strong>.</p>
<p style="margin:0 0 14px 0;">Si se libera un lugar, te aprobaremos automáticamente y te enviaremos por este correo las instrucciones del evento.</p>
@endsection
