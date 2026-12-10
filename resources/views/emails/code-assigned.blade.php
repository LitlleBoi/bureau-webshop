<!DOCTYPE html>
<html lang="nl">
<head><meta charset="UTF-8"><title>Je persoonlijke code</title></head>
<body style="margin:0; padding:0; background:#f4f1ea; font-family: Arial, Helvetica, sans-serif; color:#111;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1ea; padding:32px 16px;">
        <tr><td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border:1px solid #ddd;">
                <tr><td style="background:#111; color:#fff; padding:20px 28px; font-size:20px; font-weight:bold; letter-spacing:1px;">HET BUREAU</td></tr>
                <tr><td style="padding:28px;">
                    <p style="font-size:16px; margin:0 0 16px;">Beste {{ $name }},</p>
                    <p style="font-size:16px; margin:0 0 20px;">
                        @if(count($codes) === 1)
                            Er staat een persoonlijke code voor je klaar. Hiermee kun je <strong>{{ $maxUses }} {{ $maxUses === 1 ? 'product' : 'producten' }}</strong> uitkiezen in onze webshop.
                        @else
                            Er staan {{ count($codes) }} persoonlijke codes voor je klaar. Met elke code kun je <strong>{{ $maxUses }} {{ $maxUses === 1 ? 'product' : 'producten' }}</strong> uitkiezen in onze webshop.
                        @endif
                    </p>

                    <table width="100%" cellpadding="0" cellspacing="0" style="background:#fff8d6; border:1px solid #f0d860; margin-bottom:24px;">
                        <tr><td align="center" style="padding:16px 20px;">
                            <p style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#666; margin:0 0 6px;">{{ count($codes) === 1 ? 'Jouw code' : 'Jouw codes' }}</p>
                            @foreach($codes as $code)
                                <p style="font-size:24px; font-weight:bold; letter-spacing:3px; margin:6px 0;">{{ $code }}</p>
                            @endforeach
                        </td></tr>
                    </table>

                    <p style="font-size:15px; margin:0 0 20px;">Log in, leg je producten in de winkelwagen en vul daar je code in. De code werkt alleen met jouw account.</p>
                    <p style="margin:0;"><a href="{{ route('products.index') }}" style="display:inline-block; background:#111; color:#fff; padding:14px 24px; font-size:15px; font-weight:bold; text-decoration:none;">Naar de webshop</a></p>
                    <p style="font-size:15px; margin:24px 0 0;">Met vriendelijke groet,<br><strong>Het BUREAU</strong></p>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
