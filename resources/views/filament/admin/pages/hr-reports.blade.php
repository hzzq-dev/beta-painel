<x-filament-panels::page>
  <div style="display:flex;flex-direction:column;gap:16px;">
    {{-- Filtros --}}
    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px;">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:12px;align-items:end;">
        <div>
          <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Empresa / Razão Social</label>
          <select wire:model.live="companyId" style="width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:7px 10px;font-size:13px;">
            <option value="">Todas as empresas</option>
            @foreach($options['companies'] as $cId => $cLabel)
              <option value="{{ $cId }}">{{ $cLabel }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Unidade (ex: EMPOA)</label>
          <select wire:model.live="unitCode" style="width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:7px 10px;font-size:13px;">
            <option value="">Todas as unidades</option>
            @foreach($options['units'] as $uCode)
              <option value="{{ $uCode }}">{{ $uCode }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Equipe / Setor</label>
          <select wire:model.live="team" style="width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:7px 10px;font-size:13px;">
            <option value="">Todas as equipes</option>
            @foreach($options['teams'] as $tName)
              <option value="{{ $tName }}">{{ $tName }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label style="display:block;font-size:12px;font-weight:700;color:#334155;margin-bottom:4px;">Buscar Nome / Matrícula / Cargo</label>
          <input type="text" wire:model.live.debounce.300ms="search" placeholder="Digite para filtrar..." style="width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:7px 10px;font-size:13px;" />
        </div>
      </div>

      <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;margin-top:14px;padding-top:12px;border-top:1px solid #f1f5f9;">
        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
          <button type="button" wire:click="$set('activeTab', 'schedules')"
            style="padding:8px 14px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;border:1px solid {{ $activeTab === 'schedules' ? '#1d4ed8' : '#cbd5e1' }};background:{{ $activeTab === 'schedules' ? '#1d4ed8' : '#f8fafc' }};color:{{ $activeTab === 'schedules' ? '#fff' : '#1e293b' }};">
            1. Quadro de Escalas e Horários ({{ $schedulesReport['total_employees'] }})
          </button>
          <button type="button" wire:click="$set('activeTab', 'vacations')"
            style="padding:8px 14px;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;border:1px solid {{ $activeTab === 'vacations' ? '#1d4ed8' : '#cbd5e1' }};background:{{ $activeTab === 'vacations' ? '#1d4ed8' : '#f8fafc' }};color:{{ $activeTab === 'vacations' ? '#fff' : '#1e293b' }};">
            2. Controle de Férias / Períodos Aquisitivos ({{ $vacationsReport['total_employees'] }})
          </button>
          @if($activeTab === 'vacations')
            <label style="display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;color:#334155;margin-left:8px;cursor:pointer;">
              <input type="checkbox" wire:model.live="onlyOpen" /> Apenas com saldo em aberto
            </label>
          @endif
        </div>

        <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
          <button type="button" wire:click="clearFilters" style="padding:7px 12px;border-radius:8px;font-size:12.5px;font-weight:600;border:1px solid #cbd5e1;background:#fff;color:#475569;cursor:pointer;">
            Limpar Filtros
          </button>
          @if($activeTab === 'schedules')
            <a href="{{ route('admin.hr.reports.schedules.pdf') }}{{ $qs }}" target="_blank" style="padding:8px 14px;border-radius:8px;font-size:13px;font-weight:700;background:#dc2626;color:#fff;text-decoration:none;">
              Baixar PDF (Escalas)
            </a>
            <a href="{{ route('admin.hr.reports.schedules.excel') }}{{ $qs }}" style="padding:8px 14px;border-radius:8px;font-size:13px;font-weight:700;background:#15803d;color:#fff;text-decoration:none;">
              Baixar Excel (.xlsx)
            </a>
          @else
            <a href="{{ route('admin.hr.reports.vacations.pdf') }}{{ $qs }}" target="_blank" style="padding:8px 14px;border-radius:8px;font-size:13px;font-weight:700;background:#dc2626;color:#fff;text-decoration:none;">
              Baixar PDF (Férias)
            </a>
            <a href="{{ route('admin.hr.reports.vacations.excel') }}{{ $qs }}" style="padding:8px 14px;border-radius:8px;font-size:13px;font-weight:700;background:#15803d;color:#fff;text-decoration:none;">
              Baixar Excel (.xlsx)
            </a>
          @endif
        </div>
      </div>
    </div>

    {{-- Prévia 1: Quadro de Escalas e Horários --}}
    @if($activeTab === 'schedules')
      <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px;overflow-x:auto;">
        @forelse($schedulesReport['sections'] as $sec)
          <table style="width:100%;border-collapse:collapse;font-size:12px;margin-bottom:18px;color:#0f172a;">
            <thead>
              <tr>
                <th colspan="8" style="background:#cbd5e1;border:1px solid #475569;padding:6px 8px;text-align:center;font-weight:800;font-size:12.5px;">
                  {{ $sec['title'] }}
                </th>
              </tr>
              <tr style="background:#e2e8f0;font-weight:700;font-size:11px;">
                <th style="border:1px solid #475569;padding:5px 6px;text-align:center;">EMPRESA</th>
                <th style="border:1px solid #475569;padding:5px 6px;text-align:center;">FUNÇÃO</th>
                <th style="border:1px solid #475569;padding:5px 6px;text-align:center;">NOME</th>
                <th style="border:1px solid #475569;padding:5px 6px;text-align:center;">ESCALA</th>
                <th style="border:1px solid #475569;padding:5px 6px;text-align:center;">HORÁRIOS</th>
                <th style="border:1px solid #475569;padding:5px 6px;text-align:center;">CARGA HORÁRIA DIÁRIA</th>
                <th style="border:1px solid #475569;padding:5px 6px;text-align:center;">CARGA HORÁRIA SEMANAL</th>
                <th style="border:1px solid #475569;padding:5px 6px;text-align:center;">CARGA HORÁRIA MENSAL</th>
              </tr>
            </thead>
            <tbody>
              @foreach($sec['rows'] as $row)
                <tr>
                  <td style="border:1px solid #64748b;padding:5px 6px;text-align:center;">{{ $row['company_code'] }}</td>
                  <td style="border:1px solid #64748b;padding:5px 6px;text-align:left;">{{ $row['job_title'] }}</td>
                  <td style="border:1px solid #64748b;padding:5px 6px;text-align:left;font-weight:600;">{{ $row['name'] }}</td>
                  <td style="border:1px solid #64748b;padding:5px 6px;text-align:center;">{{ $row['schedule_type'] }}</td>
                  <td style="border:1px solid #64748b;padding:5px 6px;text-align:center;">{{ $row['work_hours'] }}</td>
                  <td style="border:1px solid #64748b;padding:5px 6px;text-align:center;">{{ $row['daily_hours'] }}</td>
                  <td style="border:1px solid #64748b;padding:5px 6px;text-align:center;">{{ $row['weekly_hours'] }}</td>
                  <td style="border:1px solid #64748b;padding:5px 6px;text-align:center;">{{ $row['monthly_hours'] }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        @empty
          <p style="color:#64748b;font-size:13px;">Nenhum colaborador encontrado para os filtros aplicados.</p>
        @endforelse
      </div>
    @else
      {{-- Prévia 2: Controle de Férias --}}
      <div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px;overflow-x:auto;">
        @forelse($vacationsReport['units'] as $unit)
          @php
            $unitTotalRows = $unit['total_rows'] + count($unit['employees']);
            $printedUnit = false;
          @endphp
          <table style="width:100%;border-collapse:collapse;font-size:11.5px;margin-bottom:18px;color:#0f172a;">
            <tbody>
              @foreach($unit['employees'] as $emp)
                <tr style="background:#e2e8f0;font-weight:700;font-size:11px;">
                  @if(! $printedUnit)
                    @php $printedUnit = true; @endphp
                    <td rowspan="{{ $unitTotalRows }}" style="border:1px solid #475569;background:#cbd5e1;font-weight:800;text-align:center;writing-mode:vertical-rl;transform:rotate(180deg);padding:6px 4px;">
                      {{ $unit['unit_code'] }}
                    </td>
                  @endif
                  <th style="border:1px solid #475569;padding:5px;">MATRÍCULA</th>
                  <th style="border:1px solid #475569;padding:5px;">COLABORADOR</th>
                  <th style="border:1px solid #475569;padding:5px;">ADMISSÃO</th>
                  <th style="border:1px solid #475569;padding:5px;">PERÍODO AQUISITIVO</th>
                  <th style="border:1px solid #475569;padding:5px;">VENCIMENTO</th>
                  <th style="border:1px solid #475569;padding:5px;">LIMITE</th>
                  <th style="border:1px solid #475569;padding:5px;">SITUAÇÃO PAGAMENTO</th>
                  <th style="border:1px solid #475569;padding:5px;">DIAS GOZO</th>
                  <th style="border:1px solid #475569;padding:5px;">INÍCIO GOZO</th>
                  <th style="border:1px solid #475569;padding:5px;">TÉRMINO GOZO</th>
                  <th style="border:1px solid #475569;padding:5px;">GOZO RESTANTE</th>
                </tr>

                @php $printedEmp = false; @endphp
                @foreach($emp['periods'] as $per)
                  @foreach($per['enjoyments'] as $eIdx => $enj)
                    <tr>
                      @if(! $printedEmp)
                        @php $printedEmp = true; @endphp
                        <td rowspan="{{ $emp['rowspan'] }}" style="border:1px solid #64748b;padding:5px;text-align:center;font-weight:700;">{{ $emp['registration_number'] }}</td>
                        <td rowspan="{{ $emp['rowspan'] }}" style="border:1px solid #64748b;padding:5px;text-align:center;font-weight:700;">{{ $emp['name'] }}</td>
                        <td rowspan="{{ $emp['rowspan'] }}" style="border:1px solid #64748b;padding:5px;text-align:center;">{{ $emp['admission_date'] }}</td>
                      @endif

                      @if($eIdx === 0)
                        <td rowspan="{{ $per['rowspan'] }}" style="border:1px solid #64748b;padding:5px;text-align:center;">{{ $per['label'] }}</td>
                        <td rowspan="{{ $per['rowspan'] }}" style="border:1px solid #64748b;padding:5px;text-align:center;">{{ $per['due_date'] }}</td>
                        <td rowspan="{{ $per['rowspan'] }}" style="border:1px solid #64748b;padding:5px;text-align:center;">{{ $per['limit_date'] }}</td>
                      @endif

                      <td style="border:1px solid #64748b;padding:5px;text-align:center;">{{ $enj['payment_status'] }}</td>
                      <td style="border:1px solid #64748b;padding:5px;text-align:center;">{{ $enj['days_count'] }}</td>
                      <td style="border:1px solid #64748b;padding:5px;text-align:center;">{{ $enj['start_date'] }}</td>
                      <td style="border:1px solid #64748b;padding:5px;text-align:center;">{{ $enj['end_date'] }}</td>

                      @if($eIdx === 0)
                        <td rowspan="{{ $per['rowspan'] }}" style="border:1px solid #64748b;padding:5px;text-align:center;font-weight:800;color:{{ $per['remaining_days'] > 0 ? '#b45309' : '#15803d' }};">
                          {{ $per['remaining_days'] }}
                        </td>
                      @endif
                    </tr>
                  @endforeach
                @endforeach
              @endforeach
            </tbody>
          </table>
        @empty
          <p style="color:#64748b;font-size:13px;">Nenhum registro de férias encontrado para os filtros aplicados.</p>
        @endforelse
      </div>
    @endif
  </div>
</x-filament-panels::page>
