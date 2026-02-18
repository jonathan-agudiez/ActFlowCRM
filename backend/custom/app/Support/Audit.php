<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class Audit
{
  public static function log(int $firmId, ?int $actorUserId, string $action, array $payload = []): void
  {
    if (!DB::getSchemaBuilder()->hasTable('activity_logs')) return;

    DB::table('activity_logs')->insert([
      'firm_id' => $firmId,
      'user_id' => $actorUserId,
      'action' => $action,
      'payload' => json_encode($payload),
      'created_at' => CarbonImmutable::now('UTC'),
      'updated_at' => CarbonImmutable::now('UTC'),
    ]);
  }
}
