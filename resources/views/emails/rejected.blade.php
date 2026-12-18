@extends('emails.layout')
@section('heading', 'Sobre tu registro')
@section('content')
<p style="margin:0 0 14px 0;">Revisamos tu registro para <strong>{{ $event->name }}</strong> y lamentablemente no pudimos aceptarlo.</p>
<p style="margin:0 0 14px 0;padding:12px 14px;background:#FDECEC;border-radius:10px;"><strong>Motivo:</strong> {{ $reason }}</p>
<p style="margin:0 0 14px 0;">Gracias por tu interés en Lullage. Si crees que se trata de un error, responde a este correo.</p>
@endsection
