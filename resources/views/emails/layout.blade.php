<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('heading')</title>
</head>
<body style="margin:0;padding:0;background:#E4EAE3;font-family:Inter,Arial,Helvetica,sans-serif;color:#1A1816;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#E4EAE3;padding:24px 12px;">
<tr><td align="center">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;">
    <tr><td style="padding:0 4px 16px 4px;text-align:center;">
      <span style="display:inline-block;border:1px solid #1A1816;background:#ffffff;padding:8px 18px;text-align:center;line-height:1;">
        <span style="display:block;font-family:Belleza,Georgia,'Times New Roman',serif;font-size:24px;letter-spacing:0.14em;color:#1A1816;">LULLAGE</span>
        <span style="display:block;margin-top:3px;font-family:Arial,Helvetica,sans-serif;font-size:8px;letter-spacing:0.22em;color:#1A1816;">even skin experts</span>
      </span>
    </td></tr>
    <tr><td style="background:#FFFEFB;border:1px solid #D9D5CC;border-radius:16px;padding:32px 28px;">
      <h1 style="margin:0 0 16px 0;font-family:Belleza,Georgia,'Times New Roman',serif;font-weight:400;font-size:26px;line-height:1.25;color:#1A1816;">@yield('heading')</h1>
      <div style="font-size:15px;line-height:1.6;color:#1A1816;">
        <p style="margin:0 0 14px 0;">Hola {{ explode(' ', trim($registration->name))[0] }},</p>
        @yield('content')
      </div>
      @hasSection('button')
        <p style="margin:24px 0 4px 0;"><a href="@yield('button_url')" style="display:inline-block;background:#F0671A;color:#ffffff;text-decoration:none;font-weight:600;font-size:15px;padding:13px 26px;border-radius:999px;">@yield('button')</a></p>
      @endif
      <p style="margin:24px 0 0 0;font-size:13px;color:#5B5650;">Puedes consultar el estado de tu registro en cualquier momento:<br>
        <a href="{{ $statusUrl }}" style="color:#B5470A;word-break:break-all;">{{ $statusUrl }}</a></p>
    </td></tr>
    <tr><td style="padding:16px 8px;text-align:center;font-size:12px;color:#5B5650;">
      {{ $event->name }} · Lullage<br>
      Recibes este correo porque te registraste en nuestro evento. Si no fuiste tú, ignóralo.
    </td></tr>
  </table>
</td></tr>
</table>
</body>
</html>
