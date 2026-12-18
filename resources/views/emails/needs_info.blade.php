@extends('emails.layout')
@section('heading', 'Necesitamos que corrijas tu registro')
@section('content')
<p style="margin:0 0 14px 0;">Revisamos tu registro para <strong>{{ $event->name }}</strong> y necesitamos que lo corrijas:</p>
<p style="margin:0 0 14px 0;padding:12px 14px;background:#FFF4E5;border-radius:10px;"><strong>Motivo:</strong> {{ $reason }}</p>
<p style="margin:0 0 14px 0;">Con el botón puedes reenviar tu información sin perder tu registro. Tienes {{ $registration->resubmitsLeft() }} reenvío(s) disponible(s)@if ($registration->resubmit_expires_at) y la liga es válida hasta el {{ $registration->resubmit_expires_at->isoFormat('D [de] MMMM [de] YYYY, h:mm a') }}@endif.</p>
@endsection
@section('button', 'Corregir y reenviar')
@section('button_url', $resubmitUrl)
