<!DOCTYPE html>
<html lang="nl">
<head><meta charset="UTF-8"><title>Je persoonlijke code</title></head>
<body style="margin:0; padding:0; background:#f4f1ea; font-family: Arial, Helvetica, sans-serif; color:#111;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f1ea; padding:32px 16px;">
        <tr><td align="center">
            <table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px; background:#ffffff; border:1px solid #ddd;">
                <tr><td style="background:#111; color:#fff; padding:20px 28px; font-size:20px; font-weight:bold; letter-spacing:1px;">HET BUREAU</td></tr>
                <tr><td style="padding:28px;">
                    {{ $top }}

                    <table width="100%" cellpadding="0" cellspacing="0" style="background:#fff8d6; border:1px solid #f0d860; margin-bottom:24px;">
                        <tr><td align="center" style="padding:16px 20px;">
                            <p style="font-size:13px; font-weight:bold; text-transform:uppercase; color:#666; margin:0 0 6px;">{{ count($codes) === 1 ? 'Jouw code' : 'Jouw codes' }}</p>
                            @foreach($codes as $code)
                                <p style="font-size:24px; font-weight:bold; letter-spacing:3px; margin:6px 0;">{{ $code }}</p>
                            @endforeach
                        </td></tr>
                    </table>

                    @if($shopUrl)
                        <p style="margin:0 0 24px;"><a href="{{ $shopUrl }}" style="display:inline-block; background:#111; color:#fff; padding:14px 24px; font-size:15px; font-weight:bold; text-decoration:none;">Naar de webshop</a></p>
                    @endif
                    {{ $bottom }}
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
