<!DOCTYPE html>
<html lang="nl">
<head><meta charset="UTF-8"><title>Je bestelling ligt klaar</title></head>
<body style="margin:0; padding:0; background:#f4f1ea; font-family: Arial, Helvetica, sans-serif; color:#111;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1ea; padding:32px 16px;">
        <tr><td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border:1px solid #ddd;">
                <tr><td style="background:#111; color:#fff; padding:20px 28px; font-size:20px; font-weight:bold; letter-spacing:1px;">HET BUREAU</td></tr>
                <tr><td style="padding:28px;">
                    <p style="font-size:16px; margin:0 0 16px;">Beste {{ $name }},</p>
                    <p style="font-size:16px; margin:0 0 20px;">Goed nieuws! Je bestelling is ingepakt en <strong>ligt klaar om opgehaald te worden</strong>.</p>

                    <p style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#666; margin:0 0 8px;">Je bestelling</p>
                    <table width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #eee; margin-bottom:24px;">
                        @foreach($claims as $c)
                            <tr><td style="padding:10px 0; border-bottom:1px solid #eee; font-size:15px;">
                                <strong>{{ $c->product_name }}</strong><br>
                                <span style="color:#666; font-size:13px;">Kleur: {{ $c->color }}@if($c->size) · Maat: {{ $c->size }}@endif</span>
                            </td></tr>
                        @endforeach
                    </table>

                    <table width="100%" cellpadding="0" cellspacing="0" style="background:#fff8d6; border:1px solid #f0d860; margin-bottom:24px;">
                        <tr><td style="padding:16px 20px;">
                            <p style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#666; margin:0 0 6px;">Ophaallocatie</p>
                            <p style="font-size:16px; margin:0; white-space:pre-line;"><strong>{{ $location }}</strong></p>
                            @if($hours)
                                <p style="font-size:14px; margin:10px 0 0; color:#333;">Openingstijden: {{ $hours }}</p>
                            @endif
                            @if($note)
                                <p style="font-size:14px; margin:10px 0 0; color:#333; white-space:pre-line;">{{ $note }}</p>
                            @endif
                        </td></tr>
                    </table>

                    <p style="font-size:15px; margin:0 0 8px;">Neem deze e-mail of je medewerkerscode mee bij het ophalen.</p>
                    <p style="font-size:15px; margin:24px 0 0;">Met vriendelijke groet,<br><strong>Het BUREAU</strong></p>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
