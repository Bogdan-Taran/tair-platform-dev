<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 20mm; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 10pt; line-height: 1.55; color: #141414; }
        h1 { font-size: 17pt; line-height: 1.25; }
        p { margin: 2mm 0; }
        .text { white-space: pre-wrap; overflow-wrap: break-word; margin: 5mm 0; }
        .signature { border-top: 1px solid #999; padding-top: 4mm; }
    </style>
</head>
<body>
<h1>{{ $title }}</h1>
<p>@if($number) № {{ $number }} / @endif Версия {{ $versionNo }}</p>
<div class="text">{{ $body }}</div>
<div class="signature">
    <p>Подписант: {{ $signer }}</p>
    <p>Спортсмен: {{ $athlete }}</p>
    <p>Подтверждено по электронной почте {{ \App\Support\ContractText::date($signedAt) }}.</p>
    @if($expiresAt)<p>Действует до {{ \App\Support\ContractText::date($expiresAt) }}.</p>@endif
</div>
</body>
</html>
