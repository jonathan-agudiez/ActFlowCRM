<?php

return [
  'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),
  'portal_url' => env('PORTAL_URL', 'http://localhost:5173/portal'),

  'tenant_base_domain' => env('TENANT_BASE_DOMAIN', 'actflow.local'),
  'tenant_subdomain_mode' => env('TENANT_SUBDOMAIN_MODE', true),
  'tenant_strict' => env('TENANT_STRICT', false),
];
