<!DOCTYPE html>
<html lang="nl">
<head><meta charset="UTF-8"><title>Nieuw bericht</title></head>
<body style="margin:0; padding:0; background:#f4f1ea; font-family: Arial, Helvetica, sans-serif; color:#111;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1ea; padding:32px 16px;">
        <tr><td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border:1px solid #ddd;">
                <tr><td style="background:#111; color:#fff; padding:20px 28px; font-size:20px; font-weight:bold; letter-spacing:1px;">HET BUREAU</td></tr>
                <tr><td style="padding:28px;">
                    <p style="font-size:15px; margin:0 0 6px;"><strong>Van:</strong> {{ $name }} ({{ $email }})</p>
                    <p style="font-size:15px; margin:0 0 20px;"><strong>Onderwerp:</strong> {{ $topic }}</p>
                    <div style="font-size:16px; line-height:1.5; border-top:1px solid #eee; padding-top:20px;">{!! nl2br(e($body)) !!}</div>
                    <p style="font-size:13px; color:#666; margin:24px 0 0;">Verstuurd via het contactformulier van de webshop. Klik op Beantwoorden om {{ $name }} te antwoorden.</p>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
