<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <title>{{ $mailSubject }}</title>
</head>
<body style="margin:0; padding:24px; background:#f1f5f9; font-family:Arial, Helvetica, sans-serif; color:#0f172a;">
  <table width="100%" cellpadding="0" cellspacing="0" style="max-width:640px; margin:0 auto; background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; overflow:hidden;">
    <tr>
      <td style="background:#0f172a; color:#ffffff; padding:18px 22px;">
        <div style="font-size:11px; text-transform:uppercase; letter-spacing:1px; color:#94a3b8; font-weight:bold;">Relatório de Entrega Digital &bull; OPEC</div>
        <div style="font-size:18px; font-weight:bold; margin-top:4px;">{{ $report->campaign_name ?: $report->title }}</div>
      </td>
    </tr>
    <tr>
      <td style="padding:20px 22px; font-size:13.5px; line-height:1.55; color:#334155;">
        @if (trim($customMessage) !== '')
          <p style="margin:0 0 16px; white-space:pre-line;">{{ $customMessage }}</p>
        @else
          <p style="margin:0 0 16px;">Segue em anexo o <strong>Relatório de Entrega e Checking Digital</strong> referente à veiculação no Google Ad Manager.</p>
        @endif

        <table width="100%" cellpadding="8" cellspacing="0" style="border-collapse:collapse; margin-bottom:16px; font-size:12.5px; border:1px solid #e2e8f0;">
          <tr style="background:#f8fafc;">
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b; width:36%;"><strong>Cliente</strong></td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $report->client_name ?: '—' }}</td>
          </tr>
          @if ($report->agency_name)
          <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;"><strong>Agência</strong></td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $report->agency_name }}</td>
          </tr>
          @endif
          @if ($report->pi_number)
          <tr style="background:#f8fafc;">
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;"><strong>PI Vinculada</strong></td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ $report->pi_number }}</td>
          </tr>
          @endif
          <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;"><strong>Período Analisado</strong></td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ optional($report->start_date)->format('d/m/Y') ?: '—' }} a {{ optional($report->end_date)->format('d/m/Y') ?: '—' }}</td>
          </tr>
          <tr style="background:#f8fafc;">
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;"><strong>Impressões Entregues</strong></td>
            <td style="border-bottom:1px solid #e2e8f0; font-weight:bold; color:#0f172a;">
              {{ number_format((int) $report->delivered_impressions, 0, ',', '.') }}
              @if ((int) $report->contracted_impressions > 0)
                <span style="color:#059669;">({{ number_format((float) $report->delivery_percent, 1, ',', '.') }}% da meta de {{ number_format((int) $report->contracted_impressions, 0, ',', '.') }})</span>
              @endif
            </td>
          </tr>
          <tr>
            <td style="border-bottom:1px solid #e2e8f0; color:#64748b;"><strong>Cliques / CTR</strong></td>
            <td style="border-bottom:1px solid #e2e8f0;">{{ number_format((int) $report->total_clicks, 0, ',', '.') }} cliques &bull; CTR {{ number_format((float) $report->ctr, 2, ',', '.') }}%</td>
          </tr>
          @if ((float) $report->viewability_rate > 0)
          <tr style="background:#f8fafc;">
            <td style="color:#64748b;"><strong>Viewability (Active View)</strong></td>
            <td>{{ number_format((float) $report->viewability_rate, 2, ',', '.') }}%</td>
          </tr>
          @endif
        </table>

        <p style="margin:0; font-size:12px; color:#64748b;">O documento completo com detalhamento diário, criativos, blocos, dispositivos e evidências visuais está anexado em PDF.</p>
      </td>
    </tr>
  </table>
</body>
</html>
