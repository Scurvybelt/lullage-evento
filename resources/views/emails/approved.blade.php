@extends('emails.layout')
@section('heading', '¡Tu lugar está confirmado!')
@section('content')
<p style="margin:0 0 14px 0;">Revisamos tu ticket y <strong>tu registro para {{ $event->name }} fue aprobado</strong>. Aquí están las instrucciones y cómo será el show:</p>
@include('emails.details')
<p style="margin:14px 0 0 0;">¡Te esperamos!</p>
@endsection
