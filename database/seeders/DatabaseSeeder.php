<?php

namespace Database\Seeders;

use App\Models\Hosting;
use App\Models\HostingPlan;
use App\Models\MidtransSetting;
use App\Models\User;
use App\Models\WhmServer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAdmin();
        $this->seedWhmServer();
        $this->seedMidtransSetting();
        $this->seedHostingPlans();
        $this->seedHostings();
        $this->seedRolesAndPermissions();
    }

    private function seedAdmin(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@creativetreesgroup.com'],
            [
                'name'              => 'ADMIN CREATIVE TREES',
                'username'          => 'admin',
                'status'            => 'active',
                'password'          => bcrypt('SantriDev16+'),
                'email_verified_at' => now(),
            ]
        );
    }

    private function seedRolesAndPermissions(): void
    {
        // Generate semua permission dari Filament resources
        Artisan::call('shield:generate', [
            '--all'   => true,
            '--panel' => 'creative',
        ]);

        // ── Super Admin ───────────────────────────────────────────────────
        // super_admin bypass semua policy via gate intercept (lihat filament-shield.php)
        $superAdmin = Role::firstOrCreate([
            'name'       => 'super_admin',
            'guard_name' => 'web',
        ]);

        // ── Admin ─────────────────────────────────────────────────────────
        // Bisa kelola semua resource kecuali roles & permissions
        $admin = Role::firstOrCreate([
            'name'       => 'admin',
            'guard_name' => 'web',
        ]);

        $adminPermissions = Permission::where('guard_name', 'web')
            ->where('name', 'not like', '%role%')
            ->where('name', 'not like', '%permission%')
            ->pluck('name');

        $admin->syncPermissions($adminPermissions);

        // ── Client ────────────────────────────────────────────────────────
        // Hanya bisa melihat order dan hosting miliknya
        $client = Role::firstOrCreate([
            'name'       => 'client',
            'guard_name' => 'web',
        ]);

        $clientPermissions = Permission::where('guard_name', 'web')
            ->whereIn('name', [
                'view_any_order',
                'view_order',
                'view_any_hosting',
                'view_hosting',
                'view_any_payment_transaction',
                'view_payment_transaction',
            ])
            ->pluck('name');

        $client->syncPermissions($clientPermissions);

        // ── Assign super_admin ke user admin ──────────────────────────────
        $adminUser = User::query()->where('email', 'admin@creativetreesgroup.com')->first();

        if ($adminUser && ! $adminUser->hasRole('super_admin')) {
            $adminUser->assignRole('super_admin');
        }
    }

    private function seedWhmServer(): WhmServer
    {
        return WhmServer::query()->updateOrCreate(
            ['name' => 'Primary WHM Server'],
            [
                'host'               => '76.13.177.196',
                'port'               => 2087,
                'username'           => 'root',
                'api_token'          => 'CHANGE_ME_WITH_REAL_WHM_TOKEN',
                'use_ssl'            => true,
                'verify_tls'         => true,
                'is_primary'         => true,
                'server_location'    => 'Jakarta, ID',
                'default_nameserver' => 'ns1.creativetreesgroup.com',
                'nameserver_2'       => 'ns2.creativetreesgroup.com',
                'default_owner'      => 'root',
                'status'             => 'active',
                'last_ping_status'   => 'unknown',
            ]
        );
    }

    private function seedMidtransSetting(): void
    {
        MidtransSetting::query()->updateOrCreate(
            ['name' => 'Primary Midtrans Configuration'],
            [
                'environment'            => 'sandbox',
                'is_active'              => true,
                'is_3ds'                 => true,
                'is_sanitized'           => true,
                'payment_expiry_minutes' => 1440,
                'enabled_payments'       => ['credit_card', 'bank_transfer', 'gopay', 'shopeepay', 'qris'],
                'notification_url'       => env('APP_URL', 'http://localhost') . '/api/midtrans/webhook',
                'finish_url'             => env('APP_URL', 'http://localhost') . '/payment/finish',
                'unfinish_url'           => env('APP_URL', 'http://localhost') . '/payment/unfinish',
                'error_url'              => env('APP_URL', 'http://localhost') . '/payment/error',
                'sandbox_merchant_id'    => 'CHANGE_ME_SANDBOX_MERCHANT_ID',
                'sandbox_client_key'     => 'CHANGE_ME_SANDBOX_CLIENT_KEY',
                'sandbox_server_key'     => 'CHANGE_ME_SANDBOX_SERVER_KEY',
            ]
        );
    }

    private function seedHostingPlans(): void
    {
        $plans = [
            [
                'code'               => 'STARTER',
                'name'               => 'Starter Plan',
                'provider_package'   => 'starter',
                'cpu_cores'          => 1,
                'ram_mb'             => '1 GB',
                'storage_mb'         => '50 GB',
                'bandwidth_mb'       => '500 GB',
                'monthly_price'      => 150000,
                'status'             => 'active',
                'description'        => 'Paket ideal untuk website personal dan landing page.',
                'max_addon_domains'  => 1,
                'max_subdomains'     => 5,
                'max_email_accounts' => 5,
                'max_databases'      => 3,
                'max_ftp_accounts'   => 3,
                'max_inodes'         => 100000,
            ],
            [
                'code'               => 'BUSINESS',
                'name'               => 'Business Plan',
                'provider_package'   => 'business',
                'cpu_cores'          => 2,
                'ram_mb'             => '4 GB',
                'storage_mb'         => '200 GB',
                'bandwidth_mb'       => '2 TB',
                'monthly_price'      => 450000,
                'status'             => 'active',
                'description'        => 'Optimal untuk bisnis kecil dan menengah dengan trafik sedang.',
                'max_addon_domains'  => 10,
                'max_subdomains'     => 25,
                'max_email_accounts' => 25,
                'max_databases'      => 15,
                'max_ftp_accounts'   => 15,
                'max_inodes'         => 300000,
            ],
            [
                'code'               => 'ENTERPRISE',
                'name'               => 'Enterprise Plan',
                'provider_package'   => 'enterprise',
                'cpu_cores'          => 4,
                'ram_mb'             => '8 GB',
                'storage_mb'         => '500 GB',
                'bandwidth_mb'       => '5 TB',
                'monthly_price'      => 950000,
                'status'             => 'active',
                'description'        => 'Performa tinggi untuk aplikasi bisnis dan trafik besar.',
                'max_addon_domains'  => null,
                'max_subdomains'     => null,
                'max_email_accounts' => null,
                'max_databases'      => null,
                'max_ftp_accounts'   => null,
                'max_inodes'         => null,
            ],
        ];

        foreach ($plans as $plan) {
            HostingPlan::query()->updateOrCreate(['code' => $plan['code']], $plan);
        }
    }

    private function seedHostings(): void
    {
        $server     = WhmServer::query()->where('name', 'Primary WHM Server')->firstOrFail();
        $adminUser  = User::query()->where('email', 'admin@creativetreesgroup.com')->first();
        $starter    = HostingPlan::query()->where('code', 'STARTER')->firstOrFail();
        $business   = HostingPlan::query()->where('code', 'BUSINESS')->firstOrFail();
        $enterprise = HostingPlan::query()->where('code', 'ENTERPRISE')->firstOrFail();

        $hostings = [
            [
                'user_id'          => $adminUser?->id,
                'name'             => 'Server Creative Trees Alpha',
                'domain'           => 'alpha.creativetreesgroup.com',
                'access_cpanel'    => 'https://alpha.creativetreesgroup.com:2083',
                'ip_address'       => '103.219.251.169',
                'username'         => 'alphaadmin',
                'password'         => 'Alpha#2026',
                'email'            => 'alpha@creativetreesgroup.com',
                'setup_date'       => Carbon::parse('2026-01-15 08:30:00'),
                'quota'            => '500 GB',
                'disk_usage'       => '120 GB',
                'package'          => 'business',
                'bandwidth_usage'  => '980 GB',
                'themes'           => 'Jupiter',
                'expiry_date'      => Carbon::now()->addMonths(6)->toDateString(),
                'hosting_provider' => 'Creative Trees Provider',
                'status'           => 'active',
                'whm_server_id'    => $server->id,
                'hosting_plan_id'  => $business->id,
            ],
            [
                'user_id'          => $adminUser?->id,
                'name'             => 'Portal Labs Production',
                'domain'           => 'portal.creativetreesgroup.com',
                'access_cpanel'    => 'https://portal.creativetreesgroup.com:2083',
                'ip_address'       => '76.13.177.196',
                'username'         => 'portalops',
                'password'         => 'Portal#2026',
                'email'            => 'ops@creativetreesgroup.com',
                'setup_date'       => Carbon::parse('2026-01-20 10:45:00'),
                'quota'            => '1.25 TB',
                'disk_usage'       => '455 GB',
                'package'          => 'enterprise',
                'bandwidth_usage'  => '2.4 TB',
                'themes'           => 'Kadence',
                'expiry_date'      => Carbon::now()->addYear()->toDateString(),
                'hosting_provider' => 'Creative Trees Provider',
                'status'           => 'active',
                'whm_server_id'    => $server->id,
                'hosting_plan_id'  => $enterprise->id,
            ],
            [
                'user_id'          => $adminUser?->id,
                'name'             => 'Demo Client One',
                'domain'           => 'clientone.id',
                'access_cpanel'    => 'https://clientone.id:2083',
                'ip_address'       => '114.122.33.144',
                'username'         => 'clientone',
                'password'         => 'Client#12026',
                'email'            => 'admin@clientone.id',
                'setup_date'       => Carbon::parse('2026-02-01 11:00:00'),
                'quota'            => '80 GB',
                'disk_usage'       => '23 GB',
                'package'          => 'starter',
                'bandwidth_usage'  => '56 GB',
                'themes'           => 'GeneratePress',
                'expiry_date'      => Carbon::now()->addMonths(2)->toDateString(),
                'hosting_provider' => 'Creative Trees Provider',
                'status'           => 'inactive',
                'whm_server_id'    => $server->id,
                'hosting_plan_id'  => $starter->id,
            ],
        ];

        foreach ($hostings as $data) {
            Hosting::query()->updateOrCreate(
                ['username' => $data['username']],
                $data
            );
        }
    }
}
