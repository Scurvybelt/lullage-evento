@extends('emails.layout')
@section('heading', '¡Se liberó un lugar y ya estás dentro!')
@section('content')
<p style="margin:0 0 14px 0;">Estabas en la lista de espera y <strong>se liberó un lugar</strong>: tu registro para {{ $event->name }} quedó <strong>aprobado</strong>. Estas son las instrucciones y cómo será el show:</p>
@include('emails.details')
<p style="margin:14px 0 0 0;">¡Te esperamos!</p>
@endsection
