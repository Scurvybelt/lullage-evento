@extends('emails.layout')
@section('heading', 'Tu lugar fue cancelado')
@section('content')
<p style="margin:0 0 14px 0;">Tu lugar para <strong>{{ $event->name }}</strong> fue cancelado.</p>
@if ($reason)<p style="margin:0 0 14px 0;padding:12px 14px;background:#F1EFEA;border-radius:10px;"><strong>Motivo:</strong> {{ $reason }}</p>@endif
<p style="margin:0 0 14px 0;">Si crees que se trata de un error, responde a este correo.</p>
@endsection
