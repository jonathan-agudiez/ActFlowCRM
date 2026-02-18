<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
  private function firmId(): int
  {
    $firmId = \App\Support\FirmContext::firmId();
    abort_unless($firmId, 403);
    return $firmId;
  }

  public function show(Request $request)
  {
    $firmId = $this->firmId();
    $now = CarbonImmutable::now('UTC');

    $openTasks = DB::table('tasks')->where('firm_id',$firmId)->where('status','open')->count();
    $overdueTasks = DB::table('tasks')
      ->where('firm_id',$firmId)->where('status','open')
      ->whereNotNull('due_at')->where('due_at','<',$now)->count();
    $soonTasks = DB::table('tasks')
      ->where('firm_id',$firmId)->where('status','open')
      ->whereNotNull('due_at')->whereBetween('due_at', [$now, $now->addDays(7)])->count();

    $revenuePaid = (float)DB::table('invoices')->where('firm_id',$firmId)->where('status','paid')->sum('total_amount');
    $outstanding = (float)DB::table('invoices')->where('firm_id',$firmId)->where('status','!=','paid')->sum('total_amount');

    // 14-day series
    $from = $now->subDays(13)->startOfDay();
    $days = [];
    for ($i=0; $i<14; $i++) {
      $d = $from->addDays($i);
      $days[$d->toDateString()] = ['date'=>$d->toDateString(),'paid'=>0.0,'issued'=>0.0,'tasks_created'=>0];
    }

    $invIssued = DB::table('invoices')
      ->select(DB::raw('DATE(issued_on) as d'), DB::raw('SUM(total_amount) as s'))
      ->where('firm_id',$firmId)
      ->whereNotNull('issued_on')
      ->where('issued_on','>=',$from->toDateString())
      ->groupBy('d')->get();
    foreach ($invIssued as $r) {
      if (isset($days[$r->d])) $days[$r->d]['issued'] = (float)$r->s;
    }

    $invPaid = DB::table('invoices')
      ->select(DB::raw('DATE(paid_on) as d'), DB::raw('SUM(total_amount) as s'))
      ->where('firm_id',$firmId)
      ->where('status','paid')
      ->whereNotNull('paid_on')
      ->where('paid_on','>=',$from->toDateString())
      ->groupBy('d')->get();
    foreach ($invPaid as $r) {
      if (isset($days[$r->d])) $days[$r->d]['paid'] = (float)$r->s;
    }

    $tasksCreated = DB::table('tasks')
      ->select(DB::raw('DATE(created_at) as d'), DB::raw('COUNT(*) as c'))
      ->where('firm_id',$firmId)
      ->where('created_at','>=',$from)
      ->groupBy('d')->get();
    foreach ($tasksCreated as $r) {
      if (isset($days[$r->d])) $days[$r->d]['tasks_created'] = (int)$r->c;
    }

    $upcoming = DB::table('tasks')
      ->where('firm_id',$firmId)
      ->where('status','open')
      ->whereNotNull('due_at')
      ->orderBy('due_at')
      ->limit(6)
      ->get(['id','title','due_at','poa_id']);

    return response()->json([
      'kpis' => [
        'open_tasks' => $openTasks,
        'overdue_tasks' => $overdueTasks,
        'soon_tasks' => $soonTasks,
        'revenue_paid' => $revenuePaid,
        'outstanding' => $outstanding,
      ],
      'series' => array_values($days),
      'upcoming_tasks' => $upcoming,
    ]);
  }
}
