<?php

namespace Tests\Feature;

use App\Models\AffiliateUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Tabel platform (users, affiliate_commissions, dll.) tidak dibuat oleh migrasi repo ini,
 * jadi dibuat manual di SQLite in-memory dengan kolom yang dipakai dashboard saja.
 */
class AffiliatorDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('affiliate_users', function ($t) {
            $t->bigIncrements('id');
            $t->string('name'); $t->string('email')->nullable(); $t->string('password')->nullable();
            $t->string('role')->nullable(); $t->string('organization')->nullable();
            $t->string('referral_code')->nullable(); $t->text('linktree_sort')->nullable();
            $t->string('remember_token')->nullable(); $t->timestamps();
        });
        Schema::create('users', function ($t) {
            $t->bigIncrements('id'); $t->string('user_id')->nullable(); $t->string('user_name')->nullable();
            $t->string('referenced_by')->nullable(); $t->dateTime('created_at')->nullable();
            $t->dateTime('last_tryout_at')->nullable(); $t->dateTime('premium_until')->nullable();
        });
        Schema::create('affiliate_commissions', function ($t) {
            $t->bigIncrements('id'); $t->string('source_id')->nullable(); $t->string('transaction_ref')->nullable();
            $t->double('revenue')->default(0); $t->double('commission_rate')->default(0); $t->dateTime('paid_at')->nullable();
            $t->string('tenant_organization')->nullable();
        });
        Schema::create('transactions', function ($t) {
            $t->bigIncrements('id'); $t->string('reference')->nullable(); $t->string('user_id')->nullable();
            $t->unsignedBigInteger('product_id')->nullable(); $t->dateTime('paid_at')->nullable();
        });
        Schema::create('multi_tenant_products', function ($t) {
            $t->bigIncrements('id'); $t->string('name')->nullable();
        });
        Schema::create('affiliate_time_dimensions', function ($t) {
            $t->bigIncrements('id'); $t->string('nama_periode'); $t->date('start_date'); $t->date('end_date');
        });
        Schema::create('affiliate_withdrawals', function ($t) {
            $t->bigIncrements('id'); $t->unsignedBigInteger('affiliate_id'); $t->double('amount')->default(0);
            $t->string('bank_account')->nullable(); $t->string('status')->nullable(); $t->timestamps();
        });
        Schema::create('linktree_events', function ($t) {
            $t->bigIncrements('id'); $t->string('affiliator_id'); $t->string('visitor_token'); $t->boolean('is_new')->default(false);
            $t->string('event_type'); $t->text('link_url')->nullable(); $t->date('event_date'); $t->timestamp('created_at')->nullable();
        });
    }

    private function affiliator(string $role = 'affiliator'): AffiliateUser
    {
        return AffiliateUser::create(['name' => 'Rina', 'email' => 'r@x.id', 'password' => 'x', 'role' => $role, 'referral_code' => 'RINA']);
    }

    public function test_data_dihitung_per_periode_dan_dibandingkan_dengan_periode_lalu()
    {
        $u = $this->affiliator();

        // Periode ini 1-10 Des; periode lalu 21-30 Nov (10 hari sebelumnya).
        DB::table('users')->insert([
            ['user_id' => 'a', 'user_name' => 'A', 'referenced_by' => 'RINA', 'created_at' => '2026-12-02 10:00:00', 'last_tryout_at' => '2026-12-03 10:00:00'],
            ['user_id' => 'b', 'user_name' => 'B', 'referenced_by' => 'RINA', 'created_at' => '2026-12-10 23:59:00', 'last_tryout_at' => null],
            ['user_id' => 'c', 'user_name' => 'C', 'referenced_by' => 'RINA', 'created_at' => '2026-12-11 00:00:00', 'last_tryout_at' => null], // di luar periode
            ['user_id' => 'd', 'user_name' => 'D', 'referenced_by' => 'LAIN', 'created_at' => '2026-12-02 10:00:00', 'last_tryout_at' => null], // milik affiliator lain
            ['user_id' => 'e', 'user_name' => 'E', 'referenced_by' => 'RINA', 'created_at' => '2026-11-25 10:00:00', 'last_tryout_at' => null], // periode lalu
        ]);
        DB::table('multi_tenant_products')->insert(['id' => 1, 'name' => 'Paket Lengkap CPNS']);
        DB::table('transactions')->insert(['reference' => 'T1', 'user_id' => 'a', 'product_id' => 1, 'paid_at' => '2026-12-04 09:00:00']);
        DB::table('affiliate_commissions')->insert([
            ['source_id' => 'RINA', 'transaction_ref' => 'T1', 'revenue' => 200000, 'commission_rate' => 25, 'paid_at' => '2026-12-04 09:00:00'],
        ]);
        DB::table('linktree_events')->insert([
            ['affiliator_id' => 'RINA', 'visitor_token' => 'v1', 'event_type' => 'page_view', 'link_url' => null, 'event_date' => '2026-12-02'],
            ['affiliator_id' => 'RINA', 'visitor_token' => 'v1', 'event_type' => 'page_view', 'link_url' => null, 'event_date' => '2026-12-03'],
            ['affiliator_id' => 'RINA', 'visitor_token' => 'v2', 'event_type' => 'page_view', 'link_url' => null, 'event_date' => '2026-12-03'],
            ['affiliator_id' => 'RINA', 'visitor_token' => 'v1', 'event_type' => 'link_click', 'link_url' => 'https://jagotes.id/cpns/checkout/?code=RINA', 'event_date' => '2026-12-03'],
            ['affiliator_id' => 'RINA', 'visitor_token' => 'v3', 'event_type' => 'link_click', 'link_url' => 'https://portal-cpns.jagotes.id/langganan?code=RINA', 'event_date' => '2026-12-03'],
            ['affiliator_id' => 'RINA', 'visitor_token' => 'v2', 'event_type' => 'link_click', 'link_url' => 'https://portal-cpns.jagotes.id/tryout-room/215', 'event_date' => '2026-12-03'],
        ]);

        $res = $this->actingAs($u)->getJson(route('dashboard.data', ['start_date' => '2026-12-01', 'end_date' => '2026-12-10']))->assertOk();

        $res->assertJsonPath('current.new_users', 2)       // a dan b
            ->assertJsonPath('current.tryout', 1)
            ->assertJsonPath('current.premium', 1)
            ->assertJsonPath('current.komisi', 50000)       // 200.000 x commission_rate 25%
            ->assertJsonPath('previous.new_users', 1)       // e
            ->assertJsonPath('funnel.visits', 3)
            ->assertJsonPath('funnel.visitors', 2)
            ->assertJsonPath('funnel.checkout_clicks', 2)   // hanya link /langganan atau /checkout (lama)
            ->assertJsonPath('transaksi.0.buyer', 'A')
            ->assertJsonPath('transaksi.0.komisi', 50000);  // 200.000 x commission_rate 25%
    }

    public function test_validasi_tanggal_dan_akses_partner()
    {
        $u = $this->affiliator();
        $this->actingAs($u)->getJson(route('dashboard.data'))->assertStatus(422);
        $this->actingAs($u)->getJson(route('dashboard.data', ['start_date' => '2026-12-10', 'end_date' => '2026-12-01']))->assertStatus(422);

        $partner = AffiliateUser::create(['name' => 'P', 'email' => 'p@x.id', 'password' => 'x', 'role' => 'partner', 'referral_code' => 'PART']);
        $this->actingAs($partner)->getJson(route('dashboard.data', ['start_date' => '2026-12-01', 'end_date' => '2026-12-10']))->assertStatus(403);
        $this->actingAs($partner)->get(route('dashboard'))->assertRedirect(route('home'));
    }

    public function test_halaman_dashboard_tampil_dengan_link_landing()
    {
        $u = $this->affiliator();
        DB::table('affiliate_time_dimensions')->insert(['nama_periode' => 'Desember 2026', 'start_date' => '2026-12-01', 'end_date' => '2026-12-31']);

        $this->actingAs($u)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('bio.jagotes.id/u/RINA/cpns')
            ->assertSee('Desember 2026');
    }

    public function test_saldo_menghitung_hari_terakhir_rentang_penuh_sampai_23_59()
    {
        \Carbon\Carbon::setTestNow('2026-12-21 12:00:00');
        $u = $this->affiliator();

        DB::table('affiliate_commissions')->insert([
            ['source_id' => 'RINA', 'transaction_ref' => 'A', 'revenue' => 100000, 'commission_rate' => 25, 'paid_at' => '2026-11-30 23:30:00'], // tersedia (akhir bulan lalu)
            ['source_id' => 'RINA', 'transaction_ref' => 'B', 'revenue' => 100000, 'commission_rate' => 25, 'paid_at' => '2026-12-31 23:30:00'], // pending (akhir bulan ini)
            ['source_id' => 'RINA', 'transaction_ref' => 'C', 'revenue' => 100000, 'commission_rate' => 25, 'paid_at' => '2027-01-01 00:00:00'], // di luar
            ['source_id' => 'LAIN', 'transaction_ref' => 'D', 'revenue' => 100000, 'commission_rate' => 25, 'paid_at' => '2026-12-05 10:00:00'],
        ]);
        DB::table('affiliate_withdrawals')->insert(['affiliate_id' => $u->id, 'amount' => 5000]);

        $res = $this->actingAs($u)->getJson(route('dashboard.data', ['start_date' => '2026-12-01', 'end_date' => '2026-12-10']))->assertOk();
        $res->assertJsonPath('saldo.tersedia', 20000)   // 25.000 - penarikan 5.000
            ->assertJsonPath('saldo.pending', 25000);

        \Carbon\Carbon::setTestNow();
    }

    public function test_home_affiliator_memakai_halaman_dashboard_dan_admin_tetap_overview_lama()
    {
        DB::table('affiliate_time_dimensions')->insert(['nama_periode' => 'Desember 2026', 'start_date' => '2026-12-01', 'end_date' => '2026-12-31']);

        $this->actingAs($this->affiliator())->get(route('home'))
            ->assertOk()
            ->assertViewIs('page.dashboard.affiliator')
            ->assertSee('bio.jagotes.id/u/RINA/cpns');

        $this->actingAs($this->affiliator('admin'))->get(route('home'))
            ->assertOk()
            ->assertViewIs('page.overview.main');
    }
}
