<?php

namespace Database\Seeders;

use App\Models\Firm;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
  public function run(): void
  {
    // Create demo firm
    $firm = Firm::firstOrCreate(
      ['slug' => 'demo'],
      ['name' => 'Demo Solicitors S.L.', 'brand_color' => '#111111', 'support_email' => 'support@demo.test']
    );

    // Basic permission set
    $permKeys = [
      ['poa.read','Read POAs'],
      ['poa.write','Manage POAs'],
      ['matter.read','Read matters'],
      ['matter.write','Manage matters'],
      ['task.read','Read tasks'],
      ['task.write','Manage tasks'],
      ['invoice.read','Read invoices'],
      ['invoice.write','Manage invoices'],
      ['firm.manage','Manage firm'],
      ['user.manage','Manage users'],
    ];

    foreach ($permKeys as [$key,$label]) {
      Permission::firstOrCreate(['key'=>$key], ['label'=>$label]);
    }

    // Roles
    $adminRole = Role::firstOrCreate(['firm_id'=>$firm->id,'name'=>'admin']);
    $solRole   = Role::firstOrCreate(['firm_id'=>$firm->id,'name'=>'solicitor']);
    $roRole    = Role::firstOrCreate(['firm_id'=>$firm->id,'name'=>'readonly']);

    // Assign permissions
    $allPermIds = Permission::pluck('id')->all();
    foreach ($allPermIds as $pid) {
      DB::table('role_permissions')->updateOrInsert(['role_id'=>$adminRole->id,'permission_id'=>$pid],[]);
    }

    $solPermKeys = ['poa.read','poa.write','matter.read','matter.write','task.read','task.write','invoice.read'];
    $solPermIds = Permission::whereIn('key',$solPermKeys)->pluck('id')->all();
    DB::table('role_permissions')->where('role_id',$solRole->id)->delete();
    foreach ($solPermIds as $pid) {
      DB::table('role_permissions')->updateOrInsert(['role_id'=>$solRole->id,'permission_id'=>$pid],[]);
    }

    $roPermKeys = ['poa.read','matter.read','task.read','invoice.read'];
    $roPermIds = Permission::whereIn('key',$roPermKeys)->pluck('id')->all();
    DB::table('role_permissions')->where('role_id',$roRole->id)->delete();
    foreach ($roPermIds as $pid) {
      DB::table('role_permissions')->updateOrInsert(['role_id'=>$roRole->id,'permission_id'=>$pid],[]);
    }

    // Admin user
    $admin = User::firstOrCreate(
      ['email'=>'admin@demo.test'],
      ['name'=>'Demo Admin', 'password'=>Hash::make('password1234')]
    );

    DB::table('firm_user_roles')->updateOrInsert(
      ['firm_id'=>$firm->id,'user_id'=>$admin->id],
      ['role_id'=>$adminRole->id,'active'=>true,'created_at'=>now('UTC'),'updated_at'=>now('UTC')]
    );

    // Default tenant domain (subdomain)
    DB::table('firm_domains')->updateOrInsert(
      ['hostname'=>'demo.'.config('actflow.tenant_base_domain')],
      ['firm_id'=>$firm->id,'is_primary'=>true,'verified_at'=>now('UTC'),'created_at'=>now('UTC'),'updated_at'=>now('UTC')]
    );

    // Seed POA requirements
    $reqs = [
      ['poa_type'=>'general','phase'=>'intake','tag'=>'passport','label'=>'Passport (photo page)','required'=>true,'sort'=>10],
      ['poa_type'=>'general','phase'=>'intake','tag'=>'proof_address','label'=>'Proof of address','required'=>false,'sort'=>20],
      ['poa_type'=>'general','phase'=>'signing','tag'=>'signed_poa','label'=>'Signed POA','required'=>true,'sort'=>30],
      ['poa_type'=>'general','phase'=>'apostille','tag'=>'apostille','label'=>'Apostille','required'=>true,'sort'=>40],
    ];
    foreach ($reqs as $r) {
      DB::table('poa_requirements')->updateOrInsert(
        ['poa_type'=>$r['poa_type'],'tag'=>$r['tag']],
        array_merge($r,['created_at'=>now('UTC'),'updated_at'=>now('UTC')])
      );
    }

    // Sample POA
    $poaId = DB::table('poas')->insertGetId([
      'firm_id'=>$firm->id,
      'client_name'=>'John Doe',
      'client_email'=>'john.doe@example.com',
      'poa_type'=>'general',
      'status'=>'intake',
      'created_at'=>now('UTC'),
      'updated_at'=>now('UTC'),
    ]);

    DB::table('poa_events')->insert([
      'firm_id' => $firm->id,
      'poa_id' => $poaId,
      'type' => 'poa.created',
      'title' => 'POA created',
      'note' => null,
      'happened_at' => now('UTC'),
      'actor_user_id' => $admin->id,
      'created_at' => now('UTC'),
      'updated_at' => now('UTC'),
    ]);

    // Sample tasks
    DB::table('tasks')->insert([
      [
        'firm_id'=>$firm->id,
        'poa_id'=>$poaId,
        'title'=>'Request passport scan (client)',
        'status'=>'open',
        'due_at'=>now('UTC')->addHours(6),
        'assigned_user_id'=>$admin->id,
        'created_at'=>now('UTC'),
        'updated_at'=>now('UTC'),
      ],
      [
        'firm_id'=>$firm->id,
        'poa_id'=>$poaId,
        'title'=>'Chase apostille shipping tracking',
        'status'=>'open',
        'due_at'=>now('UTC')->subHours(12),
        'assigned_user_id'=>$admin->id,
        'created_at'=>now('UTC'),
        'updated_at'=>now('UTC'),
      ],
    ]);

    // Sample invoice with items
    $invId = DB::table('invoices')->insertGetId([
      'firm_id'=>$firm->id,
      'poa_id'=>$poaId,
      'client_name'=>'John Doe',
      'client_email'=>'john.doe@example.com',
      'number'=>'INV-2026-0001',
      'currency'=>'EUR',
      'vat_rate'=>0.21,
      'status'=>'issued',
      'issued_on'=>now('UTC')->toDateString(),
      'due_on'=>now('UTC')->addDays(7)->toDateString(),
      'paid_on'=>null,
      'amount'=>0,
      'tax_amount'=>0,
      'total_amount'=>0,
      'notes'=>'POA handling + apostille coordination',
      'created_at'=>now('UTC'),
      'updated_at'=>now('UTC'),
    ]);
    DB::table('invoice_items')->insert([
      [
        'invoice_id'=>$invId,
        'description'=>'POA preparation + certification',
        'qty'=>1,
        'unit_price'=>180,
        'line_total'=>180,
        'created_at'=>now('UTC'),
        'updated_at'=>now('UTC'),
      ],
      [
        'invoice_id'=>$invId,
        'description'=>'Courier & apostille coordination',
        'qty'=>1,
        'unit_price'=>45,
        'line_total'=>45,
        'created_at'=>now('UTC'),
        'updated_at'=>now('UTC'),
      ],
    ]);
    // quick totals
    $subtotal = 225;
    $tax = round($subtotal * 0.21, 2);
    $total = $subtotal + $tax;
    DB::table('invoices')->where('id',$invId)->update([
      'amount'=>$subtotal,
      'tax_amount'=>$tax,
      'total_amount'=>$total,
      'updated_at'=>now('UTC'),
    ]);
  }
}
