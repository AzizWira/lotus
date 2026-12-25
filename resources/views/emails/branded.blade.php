<!doctype html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="format-detection" content="telephone=no,date=no,address=no,email=no">
    <title>{{ $subjectLine }}</title>
    <style>
        body,table,td,a{-webkit-text-size-adjust:100%;-ms-text-size-adjust:100%}
        table,td{mso-table-lspace:0pt;mso-table-rspace:0pt}
        img{border:0;outline:none;text-decoration:none;-ms-interpolation-mode:bicubic}
        @media only screen and (max-width:600px){.outer-pad{padding:20px 12px!important}.content-pad{padding:28px 22px!important}.email-title{font-size:29px!important}.header-pad{padding:24px 22px!important}.detail-label{width:40%!important}.detail-value{word-break:break-word}.fallback-url{word-break:break-all!important}}
    </style>
</head>
@php
    $colors = match($accent) {
        'sage' => ['pale'=>'#edf0e4','strong'=>'#687746','border'=>'#dce2cd'],
        'gold' => ['pale'=>'#fbf0d8','strong'=>'#926b35','border'=>'#eedfbd'],
        default => ['pale'=>'#eee3f4','strong'=>'#9674af','border'=>'#e1d2e9'],
    };
    $logoCid = $message->embed(public_path('images/email-logo.png'));
    $patternCid = $message->embed(public_path('images/email-pattern.png'));
    $previewText = $headline.' — '.($lines[0] ?? 'Ada kabar baru untuk wishlist-mu.');
@endphp
<body style="margin:0;padding:0;width:100%!important;background-color:#fcf9f5;color:#50382e;font-family:Arial,Helvetica,sans-serif;">
<div style="display:none;font-size:1px;line-height:1px;max-height:0;max-width:0;opacity:0;overflow:hidden;mso-hide:all;">{{ $previewText }}</div>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#fcf9f5" background="{{ $patternCid }}" style="width:100%;background-color:#fcf9f5;background-image:url('{{ $patternCid }}');">
<tr><td align="center" class="outer-pad" style="padding:36px 16px;">
    <!--[if mso]><table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0"><tr><td><![endif]-->
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;">
        <tr><td align="center" style="padding:0 12px 22px;font-size:10px;line-height:18px;letter-spacing:2px;color:#987ba9;">A LITTLE MAIL FROM YOUR WISHLIST HOME</td></tr>
        <tr><td style="background-color:#fffdf9;border:1px solid #e7ddeb;border-radius:20px;overflow:hidden;" bgcolor="#fffdf9">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                <tr><td class="header-pad" style="padding:26px 32px;background-color:#f1e9f6;border-radius:20px 20px 0 0;border-bottom:1px solid #e6d8ee;" bgcolor="#f1e9f6">
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0"><tr>
                        <td width="91" valign="middle"><img src="{{ $logoCid }}" width="76" height="76" alt="Jajanan Lotus" style="display:block;width:76px;height:76px;"></td>
                        <td valign="middle"><p style="margin:0;font-family:Georgia,'Times New Roman',serif;font-size:26px;font-weight:bold;line-height:32px;letter-spacing:-1px;color:#624333;">Jajanan Lotus</p><p style="margin:5px 0 0;font-size:11px;line-height:18px;color:#917b9b;">a little closer to your wishlist</p></td>
                    </tr></table>
                </td></tr>
                <tr><td class="content-pad" style="padding:34px 34px 30px;">
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0"><tr><td style="padding:7px 10px;background-color:{{ $colors['pale'] }};border:1px solid {{ $colors['border'] }};border-radius:5px;color:{{ $colors['strong'] }};font-size:10px;line-height:14px;letter-spacing:1px;font-weight:bold;">{{ mb_strtoupper($category) }}</td></tr></table>
                    <h1 class="email-title" style="margin:20px 0 22px;font-family:Georgia,'Times New Roman',serif;font-size:34px;line-height:1.2;letter-spacing:-1px;font-weight:normal;color:#50382e;">{{ $headline }}</h1>
                    <p style="margin:0 0 18px;font-size:15px;line-height:25px;color:#745c52;">Halo <strong style="color:#50382e;">{{ $recipientName }}</strong>,</p>
                    @foreach($lines as $line)
                        <p style="margin:0 0 15px;font-size:14px;line-height:25px;color:#8b7772;">{{ $line }}</p>
                    @endforeach
                    @if(count($details))
                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:23px 0 8px;background-color:#faf6fc;border:1px solid #e8deed;border-radius:10px;" bgcolor="#faf6fc">
                        @foreach($details as $label=>$value)
                        <tr><td class="detail-label" width="42%" valign="top" style="padding:12px 16px;font-size:12px;line-height:20px;color:#98819f;{{ !$loop->last ? 'border-bottom:1px solid #eee5f1;' : '' }}">{{ $label }}</td><td class="detail-value" valign="top" style="padding:12px 16px;font-size:13px;line-height:20px;font-weight:bold;color:#624333;{{ !$loop->last ? 'border-bottom:1px solid #eee5f1;' : '' }}">{{ $value }}</td></tr>
                        @endforeach
                    </table>
                    @endif
                    @if($actionText && $actionUrl)
                    <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:26px 0 8px;"><tr><td align="center" bgcolor="{{ $colors['strong'] }}" style="background-color:{{ $colors['strong'] }};border-radius:8px;mso-padding-alt:14px 24px;">
                        <a href="{{ $actionUrl }}" style="display:inline-block;padding:14px 24px;border:1px solid {{ $colors['strong'] }};border-radius:8px;font-size:13px;font-weight:bold;line-height:19px;text-decoration:none;color:#ffffff;mso-padding-alt:0;text-underline-color:{{ $colors['strong'] }};">{{ $actionText }}</a>
                    </td></tr></table>
                    @endif
                    @if($footnote)
                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin-top:24px;border:1px solid #eedfbd;border-radius:9px;background-color:#fff7e6;" bgcolor="#fff7e6"><tr><td style="padding:14px 16px;font-size:12px;line-height:21px;color:#92754b;">{{ $footnote }}</td></tr></table>
                    @endif
                    <p style="margin:28px 0 0;font-family:Georgia,'Times New Roman',serif;font-style:italic;font-size:17px;line-height:25px;color:#a080b4;">Dari wishlist, jadi milikmu.</p>
                    <p style="margin:5px 0 0;font-size:12px;line-height:20px;color:#9a877e;">Dengan perhatian kecil, tim Jajanan Lotus</p>
                </td></tr>
                @if($actionText && $actionUrl)
                <tr><td class="content-pad" style="padding:20px 34px;background-color:#fbf7f1;border-top:1px solid #eee4da;" bgcolor="#fbf7f1">
                    <p style="margin:0 0 6px;font-size:11px;line-height:19px;color:#a08c81;">Tombol belum terbuka? Salin tautan ini ke browser:</p>
                    <a class="fallback-url" href="{{ $actionUrl }}" style="font-size:11px;line-height:18px;color:#9674af;text-decoration:underline;word-break:break-all;overflow-wrap:anywhere;">{{ $actionUrl }}</a>
                </td></tr>
                @endif
            </table>
        </td></tr>
        <tr><td align="center" style="padding:24px 18px 0;font-size:10px;line-height:19px;color:#aa978e;">Email otomatis dari Jajanan Lotus.<br>Butuh bantuan? Hubungi tim melalui <a href="{{ url('/team') }}" style="color:#9473aa;text-decoration:underline;">halaman Tim admin</a>.<br><span style="color:#b6a59c;">Jangan bagikan kata sandi atau tautan keamanan akunmu.</span></td></tr>
    </table>
    <!--[if mso]></td></tr></table><![endif]-->
</td></tr></table>
</body>
</html>
