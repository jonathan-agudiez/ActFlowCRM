<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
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
    $q = Notification::query()
      ->where('firm_id', $firmId)
      ->where('user_id', $request->user()->id);

    if ($request->boolean('unread')) {
      $q->whereNull('read_at');
    }

    $rows = $q->orderByDesc('id')->limit(50)->get();
    return response()->json($rows);
  }

  public function read(Request $request, Notification $notification)
  {
    $firmId = $this->firmId();
    abort_unless($notification->firm_id === $firmId && $notification->user_id === $request->user()->id, 404);
    $notification->read_at = now('UTC');
    $notification->save();
    return response()->json(['ok'=>true]);
  }

  public function readAll(Request $request)
  {
    $firmId = $this->firmId();
    Notification::query()
      ->where('firm_id', $firmId)
      ->where('user_id', $request->user()->id)
      ->whereNull('read_at')
      ->update(['read_at'=>now('UTC')]);
    return response()->json(['ok'=>true]);
  }
}
