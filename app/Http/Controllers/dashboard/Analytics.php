<?php

namespace App\Http\Controllers\dashboard;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class Analytics extends Controller
{
  public function index()
  {
    $tenantId = session('tenant_id') ?? 1;
    $tenant = DB::table('tenants')->find($tenantId);

    $today = Carbon::today();

    // Agendamentos de hoje (inclui cancelados — a view exibe o status de cada um)
    $todayAppointments = DB::table('schedules')
      ->join('services', 'services.id', '=', 'schedules.service_id')
      ->join('users as employees', 'employees.id', '=', 'schedules.employee_id')
      ->join('users as clients', 'clients.id', '=', 'schedules.client_id')
      ->where('schedules.tenant_id', $tenantId)
      ->where('schedules.day', $today->toDateString())
      ->select(
        'schedules.id',
        'schedules.hour',
        'schedules.cancel',
        'services.name as service_name',
        'services.price as service_price',
        'employees.name as employee_name',
        'clients.name as client_name'
      )
      ->orderBy('schedules.hour')
      ->get();

    $activeToday = $todayAppointments->where('cancel', 0);

    $todayTotal = $activeToday->count();
    $todayCancelled = $todayAppointments->count() - $todayTotal;

    // Faturamento: soma dos valores dos agendamentos não cancelados
    // (price pode ser NULL → tratado como 0), mesma regra do AgendaReport.
    $todayRevenue = (float) $activeToday->sum('service_price');

    // Próximo atendimento de hoje ainda não iniciado (destacado na tabela)
    $nextAppointmentId = $activeToday
      ->firstWhere('hour', '>=', now()->format('H:i:s'))
      ?->id;

    // Consolidado do mês corrente (apenas não cancelados)
    $month = DB::table('schedules')
      ->join('services', 'services.id', '=', 'schedules.service_id')
      ->where('schedules.tenant_id', $tenantId)
      ->where('schedules.cancel', false)
      ->whereBetween('schedules.day', [
        $today->copy()->startOfMonth()->toDateString(),
        $today->copy()->endOfMonth()->toDateString(),
      ])
      ->selectRaw('COUNT(*) as total, COALESCE(SUM(services.price), 0) as revenue')
      ->first();

    // Agendamentos por dia nos próximos 7 dias (régua semanal)
    $upcomingByDay = DB::table('schedules')
      ->where('tenant_id', $tenantId)
      ->where('cancel', false)
      ->whereBetween('day', [
        $today->copy()->addDay()->toDateString(),
        $today->copy()->addDays(7)->toDateString(),
      ])
      ->selectRaw('day, COUNT(*) as total')
      ->groupBy('day')
      ->pluck('total', 'day');

    $nextDays = collect(range(1, 7))->map(function (int $i) use ($today, $upcomingByDay) {
      $date = $today->copy()->addDays($i);

      return [
        'date' => $date,
        'total' => (int) ($upcomingByDay[$date->toDateString()] ?? 0),
      ];
    });

    $hour = (int) now()->format('H');
    $greeting = $hour < 12 ? 'Bom dia' : ($hour < 18 ? 'Boa tarde' : 'Boa noite');

    return view('content.dashboard.dashboards-analytics', [
      'tenant' => $tenant,
      'greeting' => $greeting,
      'todayAppointments' => $todayAppointments,
      'todayTotal' => $todayTotal,
      'todayCancelled' => $todayCancelled,
      'todayRevenue' => $todayRevenue,
      'nextAppointmentId' => $nextAppointmentId,
      'monthTotal' => (int) $month->total,
      'monthRevenue' => (float) $month->revenue,
      'nextDays' => $nextDays,
    ]);
  }
}
