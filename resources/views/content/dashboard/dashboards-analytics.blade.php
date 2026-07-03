@extends('layouts/contentNavbarLayout')

@section('title', 'Dashboard')

@section('content')

{{-- Cabeçalho: saudação + ações rápidas --}}
<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
        <h4 class="mb-1">{{ $greeting }}, {{ auth()->user()->name }}! 👋</h4>
        <p class="text-muted mb-0">
            {{ $tenant?->name }} &nbsp;·&nbsp; {{ now()->locale('pt_BR')->isoFormat('dddd, D [de] MMMM [de] YYYY') }}
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('schedule-create') }}" class="btn btn-primary">
            <i class="mdi mdi-plus me-1"></i> Novo agendamento
        </a>
        <a href="{{ route('schedule.admin') }}" class="btn btn-outline-primary">
            <i class="mdi mdi-calendar-month-outline me-1"></i> Agenda da semana
        </a>
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">
            <i class="mdi mdi-chart-bar me-1"></i> Relatórios
        </a>
    </div>
</div>

{{-- Cards de resumo do dia / mês --}}
<div class="row g-3 mb-4">

    <div class="col-6 col-md-3">
        <div class="card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center text-white"
                     style="width:46px;height:46px;border-radius:50%;background:#696cff;flex-shrink:0;">
                    <i class="mdi mdi-calendar-check-outline mdi-24px"></i>
                </div>
                <div>
                    <div class="text-muted small">Agendamentos hoje</div>
                    <h3 class="mb-0 fw-bold">{{ $todayTotal }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-3">
        <div class="card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center"
                     style="width:46px;height:46px;border-radius:50%;background:rgba(40,199,111,.15);color:#28c76f;flex-shrink:0;">
                    <i class="mdi mdi-cash-multiple mdi-24px"></i>
                </div>
                <div>
                    <div class="text-muted small">Faturamento do dia</div>
                    <h3 class="mb-0 fw-bold text-success">R$ {{ number_format($todayRevenue, 2, ',', '.') }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-3">
        <div class="card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center"
                     style="width:46px;height:46px;border-radius:50%;background:rgba(255,62,29,.15);color:#ff3e1d;flex-shrink:0;">
                    <i class="mdi mdi-close-circle-outline mdi-24px"></i>
                </div>
                <div>
                    <div class="text-muted small">Cancelamentos hoje</div>
                    <h3 class="mb-0 fw-bold text-danger">{{ $todayCancelled }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="col-6 col-md-3">
        <div class="card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="d-flex align-items-center justify-content-center"
                     style="width:46px;height:46px;border-radius:50%;background:rgba(3,195,236,.15);color:#03c3ec;flex-shrink:0;">
                    <i class="mdi mdi-finance mdi-24px"></i>
                </div>
                <div>
                    <div class="text-muted small">Faturamento do mês</div>
                    <h3 class="mb-0 fw-bold" style="color:#03c3ec;">R$ {{ number_format($monthRevenue, 2, ',', '.') }}</h3>
                    <small class="text-muted">{{ $monthTotal }} {{ $monthTotal === 1 ? 'agendamento' : 'agendamentos' }} no mês</small>
                </div>
            </div>
        </div>
    </div>

</div>

<div class="row g-4">

    {{-- Agenda de hoje --}}
    <div class="col-lg-8">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center justify-content-between pb-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center text-white"
                         style="width:38px;height:38px;border-radius:8px;background:#696cff;">
                        <i class="mdi mdi-calendar-today"></i>
                    </div>
                    <div>
                        <h5 class="card-title mb-0">Agenda de hoje</h5>
                        <small class="text-muted">{{ now()->format('d/m/Y') }}</small>
                    </div>
                </div>
                <a href="{{ route('schedule.admin') }}" class="btn btn-outline-primary btn-sm">
                    Ver agenda completa
                </a>
            </div>

            <div class="card-body {{ $todayAppointments->isEmpty() ? '' : 'p-0' }}">
                @if($todayAppointments->isEmpty())
                    <div class="text-center py-5">
                        <i class="mdi mdi-calendar-blank-outline text-muted" style="font-size:3rem;opacity:.4"></i>
                        <p class="text-muted mt-2 mb-3">Nenhum agendamento para hoje.</p>
                        <a href="{{ route('schedule-create') }}" class="btn btn-primary btn-sm">
                            <i class="mdi mdi-plus me-1"></i> Criar agendamento
                        </a>
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Horário</th>
                                    <th>Cliente</th>
                                    <th>Serviço</th>
                                    <th>Profissional</th>
                                    <th>Status</th>
                                    <th class="text-end pe-4">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($todayAppointments as $a)
                                    <tr @class(['table-active' => $a->id === $nextAppointmentId])>
                                        <td class="ps-4">
                                            <span class="badge bg-label-primary">{{ substr($a->hour, 0, 5) }}</span>
                                            @if($a->id === $nextAppointmentId)
                                                <span class="badge bg-label-info ms-1">próximo</span>
                                            @endif
                                        </td>
                                        <td class="fw-semibold">{{ $a->client_name }}</td>
                                        <td>
                                            <span class="badge bg-label-warning">{{ $a->service_name }}</span>
                                        </td>
                                        <td class="text-muted">{{ $a->employee_name }}</td>
                                        <td>
                                            @if($a->cancel)
                                                <span class="badge bg-label-danger">Cancelado</span>
                                            @elseif($a->hour < now()->format('H:i:s'))
                                                <span class="badge bg-label-success">Realizado</span>
                                            @else
                                                <span class="badge bg-label-primary">Agendado</span>
                                            @endif
                                        </td>
                                        <td class="text-end pe-4 {{ $a->cancel ? 'text-muted text-decoration-line-through' : 'fw-semibold' }}">
                                            @if($a->service_price !== null)
                                                R$ {{ number_format($a->service_price, 2, ',', '.') }}
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="5" class="text-end">Total do dia</th>
                                    <th class="text-end pe-4">R$ {{ number_format($todayRevenue, 2, ',', '.') }}</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Próximos 7 dias --}}
    <div class="col-lg-4">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center gap-3 pb-3">
                <div class="d-flex align-items-center justify-content-center text-white"
                     style="width:38px;height:38px;border-radius:8px;background:#696cff;">
                    <i class="mdi mdi-calendar-week"></i>
                </div>
                <div>
                    <h5 class="card-title mb-0">Próximos 7 dias</h5>
                    <small class="text-muted">Agendamentos confirmados</small>
                </div>
            </div>
            <div class="card-body pt-0">
                <ul class="list-group list-group-flush">
                    @foreach($nextDays as $d)
                        <li class="list-group-item d-flex align-items-center justify-content-between px-0">
                            <div>
                                <span class="fw-semibold text-capitalize">{{ $d['date']->locale('pt_BR')->isoFormat('ddd') }}</span>
                                <span class="text-muted ms-1">{{ $d['date']->format('d/m') }}</span>
                            </div>
                            @if($d['total'] > 0)
                                <span class="badge bg-label-primary">{{ $d['total'] }} {{ $d['total'] === 1 ? 'agendamento' : 'agendamentos' }}</span>
                            @else
                                <span class="badge bg-label-secondary">livre</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

</div>

@endsection
