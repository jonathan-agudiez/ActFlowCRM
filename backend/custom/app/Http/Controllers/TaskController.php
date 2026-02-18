<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class TaskController extends Controller
{
  private function firmId(): int
  {
    $firmId = \App\Support\FirmContext::firmId();
    abort_unless($firmId, 403);
    return $firmId;
  }

  public function index(Request $request)
  {
    $firmId = $this->firmId();
    $q = Task::query()->where('firm_id', $firmId);

    if ($request->filled('status')) {
      $q->where('status', $request->string('status'));
    }
    if ($request->boolean('mine')) {
      $q->where('assigned_user_id', $request->user()->id);
    }
    $due = $request->string('due')->toString();
    if ($due === 'overdue') {
      $q->where('status','open')->whereNotNull('due_at')->where('due_at','<', CarbonImmutable::now('UTC'));
    }
    if ($due === 'soon') {
      $q->where('status','open')->whereNotNull('due_at')
        ->whereBetween('due_at', [CarbonImmutable::now('UTC'), CarbonImmutable::now('UTC')->addDays(7)]);
    }

    $tasks = $q->orderByRaw('case when due_at is null then 1 else 0 end')
      ->orderBy('due_at')
      ->orderByDesc('id')
      ->limit(500)
      ->get();

    return response()->json($tasks);
  }

  public function store(Request $request)
  {
    $firmId = $this->firmId();

    $data = $request->validate([
      'title' => 'required|string|max:200',
      'poa_id' => 'nullable|integer',
      'assigned_user_id' => 'nullable|integer',
      'due_at' => 'nullable|date',
    ]);

    $task = Task::create([
      'firm_id' => $firmId,
      'poa_id' => $data['poa_id'] ?? null,
      'title' => $data['title'],
      'status' => 'open',
      'assigned_user_id' => $data['assigned_user_id'] ?? $request->user()->id,
      'due_at' => isset($data['due_at']) ? CarbonImmutable::parse($data['due_at'])->setTimezone('UTC') : null,
    ]);

    \App\Support\Audit::log($firmId, $request->user()->id, 'task.created', ['task_id'=>$task->id,'title'=>$task->title]);

    return response()->json($task, 201);
  }

  public function update(Request $request, Task $task)
  {
    $firmId = $this->firmId();
    abort_unless($task->firm_id === $firmId, 404);

    $data = $request->validate([
      'title' => 'sometimes|string|max:200',
      'status' => 'sometimes|string|max:40',
      'assigned_user_id' => 'sometimes|nullable|integer',
      'due_at' => 'sometimes|nullable|date',
    ]);

    if (array_key_exists('due_at', $data)) {
      $data['due_at'] = $data['due_at'] ? CarbonImmutable::parse($data['due_at'])->setTimezone('UTC') : null;
    }

    $task->fill($data);
    $task->save();

    \App\Support\Audit::log($firmId, $request->user()->id, 'task.updated', ['task_id'=>$task->id]);

    return response()->json($task);
  }

  public function complete(Request $request, Task $task)
  {
    $firmId = $this->firmId();
    abort_unless($task->firm_id === $firmId, 404);
    $task->status = 'done';
    $task->save();
    \App\Support\Audit::log($firmId, $request->user()->id, 'task.completed', ['task_id'=>$task->id]);
    return response()->json(['ok'=>true]);
  }

  public function reopen(Request $request, Task $task)
  {
    $firmId = $this->firmId();
    abort_unless($task->firm_id === $firmId, 404);
    $task->status = 'open';
    $task->save();
    \App\Support\Audit::log($firmId, $request->user()->id, 'task.reopened', ['task_id'=>$task->id]);
    return response()->json(['ok'=>true]);
  }

  public function destroy(Request $request, Task $task)
  {
    $firmId = $this->firmId();
    abort_unless($task->firm_id === $firmId, 404);
    $task->delete();
    \App\Support\Audit::log($firmId, $request->user()->id, 'task.deleted', ['task_id'=>$task->id]);
    return response()->json(['ok'=>true]);
  }
}
