<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MeController;
use App\Http\Controllers\PoaController;
use App\Http\Controllers\PortalLinkController;
use App\Http\Controllers\ClientPortalController;
use App\Http\Controllers\PoaPackController;
use App\Http\Controllers\FirmBrandingController;
use App\Http\Controllers\FirmPublicAssetsController;
use App\Http\Controllers\FirmDomainsController;
use App\Http\Controllers\FirmRbacController;
use App\Http\Controllers\FirmUsersController;
use App\Http\Controllers\FirmInvitesController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PreferencesController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TlsAskController;

Route::get('/health', function () {
  $dbOk = true;
  try {
    app('db')->select('select 1');
  } catch (\Throwable $e) {
    $dbOk = false;
  }

  $redisOk = null;
  try {
    // if redis is configured, ping it
    if (config('database.redis.default.host')) {
      app('redis')->connection()->ping();
      $redisOk = true;
    }
  } catch (\Throwable $e) {
    $redisOk = false;
  }

  return [
    'ok' => $dbOk && ($redisOk !== false),
    'db' => $dbOk,
    'redis' => $redisOk,
    'tenant_strict' => (bool)config('actflow.tenant_strict'),
    'env' => config('app.env'),
  ];
});

// Internal (used by Caddy on-demand TLS) — must work without tenant resolution.
Route::get('/tls/ask', TlsAskController::class);

// Public assets
Route::get('/public/firms/{firm}/logo', [FirmPublicAssetsController::class, 'logo']);

// Public invites
Route::get('/public/invites/{token}', [FirmInvitesController::class, 'showPublic']);
Route::post('/public/invites/{token}/accept', [FirmInvitesController::class, 'acceptPublic']);

// Public client portal
Route::get('/public/portal/{token}', [ClientPortalController::class, 'show']);
Route::post('/public/portal/{token}/upload', [ClientPortalController::class, 'upload']);

// Auth
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

// Tenant-protected API
Route::middleware(['tenant'])->group(function () {
  Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [MeController::class, 'show']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'show']);

    // Preferences + notifications
    Route::get('/me/preferences', [PreferencesController::class, 'show']);
    Route::patch('/me/preferences', [PreferencesController::class, 'update']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);

    // Tasks
    Route::get('/tasks', [TaskController::class, 'index'])->middleware('perm:task.read');
    Route::post('/tasks', [TaskController::class, 'store'])->middleware('perm:task.write');
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->middleware('perm:task.write');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->middleware('perm:task.write');
    Route::post('/tasks/{task}/complete', [TaskController::class, 'complete'])->middleware('perm:task.write');
    Route::post('/tasks/{task}/reopen', [TaskController::class, 'reopen'])->middleware('perm:task.write');

    // Invoices
    Route::get('/invoices', [InvoiceController::class, 'index'])->middleware('perm:invoice.read');
    Route::post('/invoices', [InvoiceController::class, 'store'])->middleware('perm:invoice.write');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->middleware('perm:invoice.read');
    Route::patch('/invoices/{invoice}', [InvoiceController::class, 'update'])->middleware('perm:invoice.write');
    Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy'])->middleware('perm:invoice.write');
    Route::post('/invoices/{invoice}/paid', [InvoiceController::class, 'markPaid'])->middleware('perm:invoice.write');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->middleware('perm:invoice.read');
    Route::get('/invoices-export.csv', [InvoiceController::class, 'exportCsv'])->middleware('perm:invoice.read');

    // POAs
    Route::get('/poas', [PoaController::class, 'index'])->middleware('perm:poa.read');
    Route::post('/poas', [PoaController::class, 'store'])->middleware('perm:poa.write');
    Route::get('/poas/{poa}', [PoaController::class, 'show'])->middleware('perm:poa.read');
    Route::patch('/poas/{poa}', [PoaController::class, 'update'])->middleware('perm:poa.write');

    // Portal link + pack
    Route::post('/poas/{poa}/portal-link', [PortalLinkController::class, 'create'])->middleware('perm:poa.write');
    Route::get('/poas/{poa}/pack', [PoaPackController::class, 'download'])->middleware('perm:poa.read');

    // Firm admin
    Route::get('/firm/branding', [FirmBrandingController::class, 'getBranding'])->middleware('perm:firm.manage');
    Route::patch('/firm/branding', [FirmBrandingController::class, 'updateBranding'])->middleware('perm:firm.manage');
    Route::post('/firm/branding/logo', [FirmBrandingController::class, 'uploadLogo'])->middleware('perm:firm.manage');

    Route::get('/firm/domains', [FirmDomainsController::class, 'index'])->middleware('perm:firm.manage');
    Route::post('/firm/domains', [FirmDomainsController::class, 'create'])->middleware('perm:firm.manage');
    Route::post('/firm/domains/verify', [FirmDomainsController::class, 'verify'])->middleware('perm:firm.manage');
    Route::post('/firm/domains/primary', [FirmDomainsController::class, 'setPrimary'])->middleware('perm:firm.manage');
    Route::delete('/firm/domains', [FirmDomainsController::class, 'delete'])->middleware('perm:firm.manage');

    Route::get('/firm/rbac', [FirmRbacController::class, 'index'])->middleware('perm:firm.manage');

    Route::get('/firm/users', [FirmUsersController::class, 'index'])->middleware('perm:user.manage');
    Route::patch('/firm/users/{user}/role', [FirmUsersController::class, 'changeRole'])->middleware('perm:user.manage');
    Route::post('/firm/users/{user}/deactivate', [FirmUsersController::class, 'deactivate'])->middleware('perm:user.manage');
    Route::post('/firm/users/{user}/reactivate', [FirmUsersController::class, 'reactivate'])->middleware('perm:user.manage');
    Route::post('/firm/users/{user}/sessions/revoke', [FirmUsersController::class, 'revokeSessions'])->middleware('perm:user.manage');

    Route::get('/firm/invites', [FirmInvitesController::class, 'index'])->middleware('perm:user.manage');
    Route::post('/firm/invites', [FirmInvitesController::class, 'create'])->middleware('perm:user.manage');
    Route::post('/firm/invites/{invite}/revoke', [FirmInvitesController::class, 'revoke'])->middleware('perm:user.manage');
  });
});
