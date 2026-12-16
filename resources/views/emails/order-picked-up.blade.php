<!DOCTYPE html>
<html lang="nl">
<head><meta charset="UTF-8"><title>Je bestelling is opgehaald</title></head>
<body style="margin:0; padding:0; background:#f4f1ea; font-family: Arial, Helvetica, sans-serif; color:#111;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1ea; padding:32px 16px;">
        <tr><td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border:1px solid #ddd;">
                <tr><td style="background:#111; color:#fff; padding:20px 28px; font-size:20px; font-weight:bold; letter-spacing:1px;">HET BUREAU</td></tr>
                <tr><td style="padding:28px;">
                    {{ $top }}

                    <p style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#666; margin:0 0 4px;">Bestelling-ID</p>
                    <p style="font-size:20px; font-weight:bold; letter-spacing:1px; margin:0 0 20px;">{{ $claims->first()->orderId() }}</p>

                    <p style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#666; margin:0 0 8px;">Je bestelling</p>
                    <table width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #eee; margin-bottom:24px;">
                        @foreach($claims as $c)
                            <tr><td style="padding:10px 0; border-bottom:1px solid #eee; font-size:15px;">
                                <strong>{{ $c->product_name }}</strong><br>
                                <span style="color:#666; font-size:13px;">Kleur: {{ $c->color }}@if($c->size) · Maat: {{ $c->size }}@endif</span>
                            </td></tr>
                        @endforeach
                    </table>

                    {{ $bottom }}
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
