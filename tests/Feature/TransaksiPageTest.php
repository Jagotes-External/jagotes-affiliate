<?php

namespace Tests\Feature;

use App\Models\AffiliateUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TransaksiPageTest extends TestCase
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
            $t->string('telp')->nullable(); $t->string('email')->nullable();
        });
        Schema::create('affiliate_commissions', function ($t) {
            $t->bigIncrements('id'); $t->string('source')->nullable(); $t->string('source_id')->nullable();
            $t->string('transaction_ref')->nullable(); $t->double('revenue')->default(0);
            $t->double('commission_rate')->default(0); $t->dateTime('paid_at')->nullable();
            $t->string('tenant_organization')->nullable();
        });
        Schema::create('transactions', function ($t) {
            $t->bigIncrements('id'); $t->string('reference')->nullable(); $t->string('user_id')->nullable();
            $t->unsignedBigInteger('product_id')->nullable(); $t->dateTime('paid_at')->nullable();
            $t->double('amount')->default(0); $t->double('fee_amount')->default(0); $t->string('payment_channel')->nullable();
        });
        Schema::create('multi_tenant_products', function ($t) {
            $t->bigIncrements('id'); $t->string('name')->nullable(); $t->string('product_type')->nullable();
        });

        DB::table('multi_tenant_products')->insert(['id' => 1, 'name' => 'Paket Lengkap CPNS', 'product_type' => 'package']);
        DB::table('users')->insert([
            ['user_id' => 'a', 'user_name' => 'Ani', 'telp' => '081', 'email' => 'a@x.id'],
            ['user_id' => 'b', 'user_name' => 'Budi', 'telp' => '082', 'email' => 'b@x.id'],
            ['user_id' => 'c', 'user_name' => 'Citra', 'telp' => '083', 'email' => 'c@x.id'],
        ]);
        $rows = [
            ['T1', 'a', 'RINA', '2026-12-05 10:00:00', 200000, 25], // Des: komisi 50.000
            ['T2', 'b', 'RINA', '2026-12-31 23:30:00', 100000, 25], // Des (hari terakhir): 25.000
            ['T3', 'c', 'RINA', '2026-11-30 23:30:00', 400000, 25], // Nov: 100.000
            ['T4', 'a', 'LAIN', '2026-12-06 10:00:00', 999999, 25], // milik affiliator lain
        ];
        foreach ($rows as [$ref, $uid, $src, $paid, $rev, $rate]) {
            DB::table('transactions')->insert(['reference' => $ref, 'user_id' => $uid, 'product_id' => 1, 'paid_at' => $paid, 'amount' => $rev, 'fee_amount' => 0, 'payment_channel' => 'QRIS']);
            DB::table('affiliate_commissions')->insert(['source' => 'affiliate_link', 'source_id' => $src, 'transaction_ref' => $ref, 'revenue' => $rev, 'commission_rate' => $rate, 'paid_at' => $paid]);
        }
    }

    private function affiliator(): AffiliateUser
    {
        return AffiliateUser::create(['name' => 'Rina', 'email' => 'r@x.id', 'password' => 'x', 'role' => 'affiliator', 'referral_code' => 'RINA']);
    }

    public function test_default_bulan_berjalan_dengan_ringkasan()
    {
        \Carbon\Carbon::setTestNow('2026-12-21 12:00:00');
        $res = $this->actingAs($this->affiliator())->get(route('transaksi'))->assertOk();

        $this->assertSame(2, $res->viewData('summary')['total_transaksi']);
        $this->assertEquals(300000, $res->viewData('summary')['penjualan_bersih']);
        $this->assertSame(75000, $res->viewData('summary')['total_komisi']);
        $this->assertSame('2026-12', $res->viewData('selected'));
        $this->assertNull($res->viewData('nextMonth'));
        $res->assertSee('Ani')->assertSee('Budi')->assertDontSee('Citra');
        \Carbon\Carbon::setTestNow();
    }

    public function test_pilih_bulan_lain_dan_input_tidak_valid_kembali_ke_bulan_ini()
    {
        \Carbon\Carbon::setTestNow('2026-12-21 12:00:00');
        $u = $this->affiliator();

        $nov = $this->actingAs($u)->get(route('transaksi', ['bulan' => '2026-11']))->assertOk();
        $this->assertSame(1, $nov->viewData('summary')['total_transaksi']);
        $this->assertSame(100000, $nov->viewData('summary')['total_komisi']);
        $this->assertSame('2026-12', $nov->viewData('nextMonth'));
        $nov->assertSee('Citra');
        $nov->assertSee('<option value="2026-11" selected>', false);
        $nov->assertDontSee('<option value="2026-12" selected>', false);

        foreach (['2027-03', 'abc', '2026-13', '2020-01'] as $bad) {
            $r = $this->actingAs($u)->get(route('transaksi', ['bulan' => $bad]))->assertOk();
            $this->assertSame('2026-12', $r->viewData('selected'), $bad);
        }
        \Carbon\Carbon::setTestNow();
    }
}
