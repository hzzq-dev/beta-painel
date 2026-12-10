<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>{{ $subjectLine }}</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; font-size: 14px; color: #111827; line-height: 1.55; margin: 0; padding: 12px;">
    <p style="margin: 0 0 14px 0;">Olá!</p>

    <p style="margin: 0 0 14px 0;">
        Nome do Cliente: <strong>{{ $clientName }}</strong><br>
        Valor total líquido do PI: <strong>R$ {{ number_format($netTotal, 2, ',', '.') }}</strong><br>
        Veículo: <strong>{{ $vehicleName }}</strong><br>
        Agência: {{ $agencyLabel }}<br>
        Executivo: {{ $executiveName }}<br>
        Período da campanha: {{ $campaignPeriod }}<br>
        Link da publicação:
        @if ($publicationLink !== '')
            <a href="{{ $publicationLink }}" target="_blank" style="color: #1d4ed8;">{{ $publicationLink }}</a>
        @endif
    </p>

    <p style="margin: 14px 0 6px 0;"><strong>Produtos discriminados:</strong></p>
    <ul style="margin: 0 0 10px 18px; padding: 0;">
        @foreach ($products as $prod)
            <li style="margin-bottom: 4px;">{{ $prod }}</li>
        @endforeach
    </ul>
</body>
</html>
