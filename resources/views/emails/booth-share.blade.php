<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jullie foto's</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #333; line-height: 1.6;">
<div style="max-width: 560px; margin: 0 auto; padding: 24px; text-align: center;">
    <h1 style="color: #1f2937; font-size: 22px; margin: 0 0 12px 0;">Jullie foto's staan klaar 📸</h1>
    <p style="margin: 0 0 24px 0; color: #4b5563;">Leuk dat jullie in de photobooth stonden! Via de knop hieronder kun je de foto's bekijken en downloaden.</p>
    <a href="{{ $url }}" style="display: inline-block; padding: 14px 28px; background: #ec4899; color: #fff; text-decoration: none; border-radius: 8px; font-weight: 600;">Bekijk jullie foto's</a>
    <p style="margin: 28px 0 0 0; font-size: 12px; color: #9ca3af;">Je ontvangt deze mail omdat dit adres is ingevuld op de photobooth van {{ $session->booking?->account?->name ?? 'Flitsmoment' }}. Het adres wordt alleen hiervoor gebruikt en na 30 dagen gewist.</p>
</div>
</body>
</html>
