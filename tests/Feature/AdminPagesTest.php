<?php

namespace Tests\Feature;

use App\Models\AffiliateUser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminPagesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        \Carbon\Carbon::setTestNow('2026-12-21 12:00:00');

        Schema::create('affiliate_users', function ($t) {
            $t->bigIncrements('id');
            $t->string('name'); $t->string('email')->nullable(); $t->string('password')->nullable();
            $t->string('role')->nullable(); $t->string('organization')->nullable();
            $t->string('referral_code')->nullable(); $t->text('linktree_sort')->nullable();
            $t->string('remember_token')->nullable(); $t->timestamps();
            $t->boolean('is_show_to_admin')->default(1); $t->double('commission')->nullable();
        });
        Schema::create('users', function ($t) {
            $t->bigIncrements('id'); $t->string('referenced_by')->nullable(); $t->dateTime('created_at')->nullable();
            $t->string('user_id')->nullable(); $t->string('user_name')->nullable();
            $t->dateTime('last_tryout_at')->nullable(); $t->dateTime('premium_until')->nullable();
        });
        Schema::create('transactions', function ($t) {
            $t->bigIncrements('id'); $t->string('reference')->nullable(); $t->string('user_id')->nullable();
            $t->unsignedBigInteger('product_id')->nullable(); $t->dateTime('paid_at')->nullable();
        });
        Schema::create('multi_tenant_products', function ($t) {
            $t->bigIncrements('id'); $t->string('name')->nullable();
        });
        Schema::create('affiliate_commissions', function ($t) {
            $t->bigIncrements('id'); $t->string('source')->nullable(); $t->string('source_id')->nullable(); $t->string('transaction_ref')->nullable();
            $t->double('revenue')->default(0); $t->double('commission_rate')->default(0); $t->dateTime('paid_at')->nullable();
        });
        Schema::create('linktree_events', function ($t) {
            $t->bigIncrements('id'); $t->string('affiliator_id'); $t->string('visitor_token'); $t->string('event_type');
            $t->date('event_date');
        });
        Schema::create('affiliate_withdrawals', function ($t) {
            $t->string('id')->primary(); $t->unsignedBigInteger('affiliate_id'); $t->double('amount')->default(0);
            $t->text('bank_account')->nullable(); $t->string('status')->nullable(); $t->timestamps();
        });
        Schema::create('affiliate_time_dimensions', function ($t) {
            $t->bigIncrements('id'); $t->string('nama_periode'); $t->date('start_date'); $t->date('end_date');
        });

        DB::table('affiliate_time_dimensions')->insert([
            ['id' => 1, 'nama_periode' => 'November 2026', 'start_date' => '2026-11-01', 'end_date' => '2026-11-30'],
            ['id' => 2, 'nama_periode' => 'Desember 2026', 'start_date' => '2026-12-01', 'end_date' => '2026-12-31'],
        ]);

        $this->rina = $this->user('Rina', 'RINA');
        $this->dimas = $this->user('Dimas', 'DIMAS');
        $this->user('Partner Kita', 'PART', 'partner');

        DB::table('users')->insert([
            ['referenced_by' => 'RINA', 'created_at' => '2026-12-02 10:00:00'],
            ['referenced_by' => 'RINA', 'created_at' => '2026-12-31 23:30:00'],
            ['referenced_by' => 'RINA', 'created_at' => '2026-11-10 10:00:00'],
            ['referenced_by' => 'DIMAS', 'created_at' => '2026-12-05 10:00:00'],
            ['referenced_by' => null, 'created_at' => '2026-12-05 10:00:00'],
        ]);
        DB::table('affiliate_commissions')->insert([
            ['source' => 'affiliate_link', 'source_id' => 'RINA', 'revenue' => 200000, 'commission_rate' => 25, 'paid_at' => '2026-12-04 09:00:00'], // Des: 50.000
            ['source' => 'affiliate_code', 'source_id' => 'RINA', 'revenue' => 100000, 'commission_rate' => 25, 'paid_at' => '2026-11-04 09:00:00'], // Nov: 25.000
            ['source' => 'main_web', 'source_id' => '7', 'revenue' => 999999, 'commission_rate' => 1, 'paid_at' => '2026-12-04 09:00:00'], // bukan milik affiliator
        ]);
        DB::table('linktree_events')->insert([
            ['affiliator_id' => 'RINA', 'visitor_token' => 'v1', 'event_type' => 'page_view', 'event_date' => '2026-12-03'],
            ['affiliator_id' => 'RINA', 'visitor_token' => 'v2', 'event_type' => 'page_view', 'event_date' => '2026-12-03'],
            ['affiliator_id' => 'RINA', 'visitor_token' => 'v2', 'event_type' => 'link_click', 'event_date' => '2026-12-03'],
        ]);
        DB::table('affiliate_withdrawals')->insert([
            ['id' => 'wid-1', 'affiliate_id' => $this->rina->id, 'amount' => 10000, 'status' => 'PENDING', 'created_at' => '2026-12-17 14:20:00', 'updated_at' => '2026-12-17 14:20:00',
                'bank_account' => json_encode(['account_number' => '1234564821', 'account_name' => 'Rina Pratama', 'bank_name' => 'BCA'])],
        ]);
    }

    protected function tearDown(): void
    {
        \Carbon\Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(string $name, string $code, string $role = 'affiliator'): AffiliateUser
    {
        return AffiliateUser::create(['name' => $name, 'email' => strtolower($code) . '@x.id', 'password' => 'x', 'role' => $role, 'referral_code' => $code]);
    }

    private function admin(): AffiliateUser
    {
        return $this->user('Admin', 'ADM', 'admin');
    }

    public function test_hanya_admin_yang_boleh_mengakses()
    {
        foreach (['admin.summary', 'affiliator-performance', 'admin.withdrawals'] as $name) {
            $this->get(route($name))->assertRedirect('/login');
        }
        foreach (['admin.summary', 'affiliator-performance', 'admin.withdrawals'] as $name) {
            $this->actingAs($this->rina)->get(route($name))->assertStatus(403);
        }
        $this->actingAs(AffiliateUser::where('referral_code', 'PART')->first())->get(route('affiliator-performance'))->assertStatus(403);
    }

    public function test_performance_default_periode_terbaru_dengan_angka_benar()
    {
        $res = $this->actingAs($this->admin())->get(route('affiliator-performance'))->assertOk();

        $rows = $res->viewData('rows')->keyBy('referral_code');
        $this->assertCount(2, $rows);                       // admin dan partner tidak ikut
        $rina = $rows['RINA'];
        $this->assertSame(2, $rina->pendaftar);             // 2 Des dan 31 Des 23:30 (batas akhir termasuk)
        $this->assertSame(2, $rina->kunjungan);             // hanya page_view
        $this->assertSame(1, $rina->beli);
        $this->assertEquals(200000, $rina->omset);
        $this->assertSame(50000, $rina->komisi);
        $this->assertEquals(50.0, $rina->konversi);         // 1 pembeli / 2 kunjungan
        $this->assertEquals(10000, $rina->penarikan);
        $this->assertEquals(25000 - 10000, $rina->saldo);   // komisi sampai akhir bulan lalu dikurangi penarikan
        $this->assertTrue($rina->aktif);
        $this->assertSame('RINA', $res->viewData('rows')->first()->referral_code); // urut omset
        $this->assertSame('2', $res->viewData('selected'));
    }

    public function test_performance_periode_lain_filter_status_dan_input_tidak_valid()
    {
        $admin = $this->admin();
        $nov = $this->actingAs($admin)->get(route('affiliator-performance', ['periode' => '1']))->assertOk();
        $this->assertSame(1, $nov->viewData('rows')->keyBy('referral_code')['RINA']->pendaftar);
        $this->assertFalse($nov->viewData('rows')->keyBy('referral_code')['DIMAS']->aktif);

        $aktif = $this->actingAs($admin)->get(route('affiliator-performance', ['periode' => '2', 'status' => 'nonaktif']))->assertOk();
        $this->assertCount(0, $aktif->viewData('rows'));

        $semua = $this->actingAs($admin)->get(route('affiliator-performance', ['periode' => 'all']))->assertOk();
        $this->assertSame(2, $semua->viewData('rows')->keyBy('referral_code')['RINA']->pendaftar); // sampai hari ini (31 Des belum termasuk)

        $bad = $this->actingAs($admin)->get(route('affiliator-performance', ['periode' => 'x', 'status' => 'zzz']))->assertOk();
        $this->assertSame('2', $bad->viewData('selected'));
        $this->assertSame('semua', $bad->viewData('status'));
    }

    public function test_performance_ekspor_csv()
    {
        $res = $this->actingAs($this->admin())->get(route('affiliator-performance', ['export' => 'csv']))->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $csv = $res->streamedContent();
        $this->assertStringContainsString('Nama,Kode,Kunjungan', $csv);
        $this->assertStringContainsString('Rina,RINA,2,2,1', $csv);
    }

    public function test_ringkasan_hanya_menghitung_penjualan_lewat_affiliate()
    {
        $res = $this->actingAs($this->admin())->get(route('admin.summary'))->assertOk();
        $kpi = $res->viewData('kpi');

        $this->assertEquals(200000, $kpi['omset']);         // main_web tidak dihitung
        $this->assertSame(50000, $kpi['komisi']);
        $this->assertSame(1, $kpi['trx']);
        $this->assertSame(3, $kpi['pendaftar']);            // RINA 2 + DIMAS 1
        $this->assertSame(2, $kpi['total_affiliator']);
        $this->assertSame(2, $kpi['aktif']);
        $this->assertSame(1, $kpi['penarikan_n']);
        $res->assertSee('Rina');
    }

    public function test_penarikan_riwayat_ringkasan_dan_rekening_tersamar()
    {
        $res = $this->actingAs($this->admin())->get(route('admin.withdrawals'))->assertOk();
        $s = $res->viewData('summary');

        $this->assertEquals(10000, $s['total']);
        $this->assertSame(1, $s['jumlah']);
        $this->assertSame(1, $s['pending_n']);
        $this->assertEquals(15000, $s['saldo_tersedia']);   // RINA 25.000 - 10.000; DIMAS 0
        $res->assertSee('BCA ····4821', false)->assertDontSee('1234564821');
        $res->assertDontSee('Setujui');

        // Tanpa filter: penarikan di luar periode berjalan tetap tampil.
        DB::table('affiliate_withdrawals')->insert(['id' => 'wid-old', 'affiliate_id' => $this->dimas->id, 'amount' => 5000, 'status' => 'SELESAI',
            'created_at' => '2026-01-05 10:00:00', 'updated_at' => '2026-01-05 10:00:00', 'bank_account' => '{}']);
        $all = $this->actingAs($this->admin())->get(route('admin.withdrawals'))->assertOk();
        $this->assertSame(2, $all->viewData('summary')['jumlah']);
        $all->assertDontSee('name="periode"', false)->assertDontSee('name="status"', false);

        $csv = $this->actingAs($this->admin())->get(route('admin.withdrawals', ['export' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('1234564821', $csv);
    }

    public function test_hanya_role_affiliator_yang_tampil_ditandai_is_show_to_admin()
    {
        // Role kosong dan affiliator yang disembunyikan tidak dihitung; penjualannya tidak masuk omset.
        $legacy = AffiliateUser::create(['name' => 'Tanpa Role', 'email' => 'n@x.id', 'password' => 'x', 'role' => null, 'referral_code' => 'NOROLE']);
        $hidden = $this->user('Tersembunyi', 'HIDE');
        DB::table('affiliate_users')->where('id', $hidden->id)->update(['is_show_to_admin' => 0]);
        DB::table('affiliate_commissions')->insert([
            ['source' => 'affiliate_link', 'source_id' => 'HIDE', 'revenue' => 500000, 'commission_rate' => 25, 'paid_at' => '2026-12-06 09:00:00'],
            ['source' => 'affiliate_link', 'source_id' => 'NOROLE', 'revenue' => 700000, 'commission_rate' => 25, 'paid_at' => '2026-12-06 09:00:00'],
        ]);
        DB::table('affiliate_withdrawals')->insert([
            ['id' => 'wid-3', 'affiliate_id' => $legacy->id, 'amount' => 55000, 'status' => 'PENDING', 'created_at' => '2026-12-18 11:00:00', 'updated_at' => '2026-12-18 11:00:00', 'bank_account' => '{}'],
            ['id' => 'wid-2', 'affiliate_id' => $hidden->id, 'amount' => 77000, 'status' => 'PENDING', 'created_at' => '2026-12-18 10:00:00', 'updated_at' => '2026-12-18 10:00:00', 'bank_account' => '{}'],
        ]);

        $admin = $this->admin();
        $perf = $this->actingAs($admin)->get(route('affiliator-performance'))->assertOk();
        $this->assertEqualsCanonicalizing(['RINA', 'DIMAS'], $perf->viewData('rows')->pluck('referral_code')->all());
        $this->assertEquals(200000, $perf->viewData('summary')['omset']);

        $sum = $this->actingAs($admin)->get(route('admin.summary'))->assertOk()->viewData('kpi');
        $this->assertEquals(200000, $sum['omset']);
        $this->assertSame(1, $sum['penarikan_n']);

        $wd = $this->actingAs($admin)->get(route('admin.withdrawals'))->assertOk();
        $this->assertSame(1, $wd->viewData('summary')['jumlah']);
        $wd->assertDontSee('Tersembunyi');
    }

    public function test_admin_melihat_dashboard_affiliator_read_only()
    {
        $admin = $this->admin();
        $res = $this->actingAs($admin)->get(route('admin.affiliator-dashboard', 'RINA'))->assertOk();
        $res->assertViewIs('page.dashboard.affiliator')
            ->assertSee('Anda melihat dashboard')
            ->assertSee('bio.jagotes.id/u/RINA/cpns')
            ->assertSee(route('admin.affiliator-dashboard.data', 'RINA'), false)
            ->assertDontSee('Tarik saldo');

        $data = $this->actingAs($admin)
            ->getJson(route('admin.affiliator-dashboard.data', ['code' => 'RINA', 'start_date' => '2026-12-01', 'end_date' => '2026-12-31']))
            ->assertOk();
        $data->assertJsonPath('current.premium', 1)
            ->assertJsonPath('current.komisi', 50000)           // data RINA, bukan milik admin
            ->assertJsonPath('funnel.visits', 2)
            ->assertJsonPath('saldo.tersedia', 15000)           // 25.000 - penarikan 10.000
            ->assertJsonPath('saldo.pending', 50000);
    }

    public function test_dashboard_affiliator_untuk_admin_dibatasi()
    {
        $hidden = $this->user('Tersembunyi', 'HIDE');
        DB::table('affiliate_users')->where('id', $hidden->id)->update(['is_show_to_admin' => 0]);
        $partner = AffiliateUser::where('referral_code', 'PART')->first();
        $admin = $this->admin();

        $this->get(route('admin.affiliator-dashboard', 'RINA'))->assertRedirect('/login');
        $this->actingAs($this->dimas)->get(route('admin.affiliator-dashboard', 'RINA'))->assertStatus(403);
        $this->actingAs($this->dimas)->getJson(route('admin.affiliator-dashboard.data', ['code' => 'RINA', 'start_date' => '2026-12-01', 'end_date' => '2026-12-31']))->assertStatus(403);

        foreach (['HIDE', 'PART', 'TIDAKADA', 'ADM'] as $code) {
            $this->actingAs($admin)->get(route('admin.affiliator-dashboard', $code))->assertStatus(404);
            $this->actingAs($admin)->getJson(route('admin.affiliator-dashboard.data', ['code' => $code, 'start_date' => '2026-12-01', 'end_date' => '2026-12-31']))->assertStatus(404);
        }
    }

    public function test_kode_referral_beda_huruf_dan_spasi_tetap_dihitung()
    {
        // Pembeli mengetik kode huruf kecil / dengan spasi; dashboard affiliator (SQL "=") menghitungnya,
        // jadi tabel admin juga harus menghitungnya.
        DB::table('affiliate_commissions')->insert([
            ['source' => 'affiliate_code', 'source_id' => 'rina', 'revenue' => 100000, 'commission_rate' => 25, 'paid_at' => '2026-12-08 09:00:00'],
            ['source' => 'affiliate_code', 'source_id' => 'RINA ', 'revenue' => 40000, 'commission_rate' => 25, 'paid_at' => '2026-12-09 09:00:00'],
        ]);
        DB::table('users')->insert(['referenced_by' => 'Rina', 'created_at' => '2026-12-10 10:00:00']);

        $admin = $this->admin();
        $row = $this->actingAs($admin)->get(route('affiliator-performance'))->assertOk()
            ->viewData('rows')->keyBy('referral_code')['RINA'];

        $this->assertSame(3, $row->beli);                       // 200.000 + 100.000 + 40.000
        $this->assertEquals(340000, $row->omset);
        $this->assertSame(85000, $row->komisi);
        $this->assertSame(3, $row->pendaftar);                  // 2 sebelumnya + 'Rina'
    }

    public function test_sidebar_admin_hanya_tiga_menu()
    {
        $html = $this->actingAs($this->admin())->get(route('admin.summary'))->assertOk()->getContent();

        $this->assertStringContainsString('Overview', $html);
        $this->assertStringContainsString('Affiliator Performance', $html);
        $this->assertStringContainsString('Penarikan Saldo', $html);
        foreach (['<span>Saldo</span>', '<span>Pengaturan Akun</span>', 'Dashboard Affiliator', 'Administrator', 'Organization Performance'] as $gone) {
            $this->assertStringNotContainsString($gone, $html);
        }

        $aff = $this->actingAs($this->rina)->get(route('dashboard'))->assertOk();
        $aff->assertSee('<span>Saldo</span>', false)->assertSee('<span>Pengaturan Akun</span>', false);
    }

    public function test_admin_membuat_akun_affiliator()
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.affiliators.create'))->assertOk()->assertSee('Tambah Affiliator');

        // Password kosong -> dibuat otomatis dan ditampilkan sekali.
        $res = $this->actingAs($admin)->post(route('admin.affiliators.store'), [
            'name' => '  Sari Wulandari ', 'email' => 'SARI@Example.com', 'referral_code' => 'SARI', 'commission' => 25, 'password' => '',
        ])->assertRedirect(route('admin.affiliators.create'));

        $user = DB::table('affiliate_users')->where('referral_code', 'SARI')->first();
        $this->assertSame('affiliator', $user->role);
        $this->assertSame('Sari Wulandari', $user->name);
        $this->assertSame('sari@example.com', $user->email);
        $this->assertEquals(25, $user->commission);
        $this->assertSame(1, (int) $user->is_show_to_admin);

        $created = session('created');
        $this->assertSame('SARI', $created['referral_code']);
        $this->assertSame(12, strlen($created['password']));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($created['password'], $user->password));
        $this->get(route('admin.affiliators.create'))->assertSee($created['password']);   // tampil sekali setelah redirect
        $this->get(route('admin.affiliators.create'))->assertDontSee($created['password']); // dan tidak lagi

        // Password diisi admin -> tidak ditampilkan ulang.
        $this->actingAs($admin)->post(route('admin.affiliators.store'), [
            'name' => 'Budi', 'email' => 'budi@x.id', 'referral_code' => 'BUDI_1', 'commission' => 20.5, 'password' => 'rahasia123',
        ])->assertRedirect();
        $this->assertNull(session('created')['password']);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('rahasia123', DB::table('affiliate_users')->where('referral_code', 'BUDI_1')->value('password')));
        // Terlihat di halaman performa.
        $codes = $this->actingAs($admin)->get(route('affiliator-performance'))->viewData('rows')->pluck('referral_code')->all();
        $this->assertContains('SARI', $codes);
    }

    public function test_pembuatan_akun_affiliator_divalidasi_dan_dibatasi_admin()
    {
        $this->post(route('admin.affiliators.store'), [])->assertRedirect('/login');
        $this->actingAs($this->rina)->get(route('admin.affiliators.create'))->assertStatus(403);
        $this->actingAs($this->rina)->post(route('admin.affiliators.store'), ['name' => 'X'])->assertStatus(403);
        $this->assertSame(0, DB::table('affiliate_users')->where('name', 'X')->count());

        DB::table('affiliate_users')->where('referral_code', 'PART')->update(['organization' => 'SEKDIN']);
        $admin = $this->admin();
        $base = ['name' => 'Baru', 'email' => 'baru@x.id', 'referral_code' => 'BARU', 'commission' => 20];

        foreach ([
            ['email' => 'rina@x.id'],                 // email sudah dipakai
            ['referral_code' => 'RINA'],              // kode sudah dipakai
            ['referral_code' => 'sekdin'],            // kode organisasi, huruf kecil
            ['referral_code' => 'SEKDIN'],            // kode organisasi
            ['referral_code' => 'ada spasi'],         // karakter tidak valid
            ['referral_code' => 'a/b'],
            ['commission' => 101],
            ['commission' => -1],
            ['commission' => ''],
            ['password' => 'pendek'],
            ['email' => 'bukan-email'],
            ['name' => ''],
        ] as $override) {
            $this->actingAs($admin)->from(route('admin.affiliators.create'))
                ->post(route('admin.affiliators.store'), array_merge($base, $override))
                ->assertRedirect(route('admin.affiliators.create'))
                ->assertSessionHasErrors(array_keys($override));
        }
        $this->assertSame(0, DB::table('affiliate_users')->where('name', 'Baru')->count());
    }

    public function test_register_publik_ditutup()
    {
        $this->get('/register')->assertStatus(404);
        $this->post('/register', ['name' => 'X', 'email' => 'x@x.id', 'referral_code' => 'XX', 'password' => 'password123', 'password_confirmation' => 'password123'])->assertStatus(404);
        $this->assertSame(0, DB::table('affiliate_users')->where('email', 'x@x.id')->count());
        $this->get('/login')->assertOk();   // login tetap ada
    }

    public function test_superadmin_dan_admin_boleh_membuat_akun_selain_itu_tidak()
    {
        $payload = ['name' => 'Baru', 'email' => 'baru@x.id', 'referral_code' => 'BARU', 'commission' => 20, 'password' => 'rahasia123'];

        // Hanya admin dan superadmin.
        foreach ([$this->rina, AffiliateUser::where('referral_code', 'PART')->first()] as $blocked) {
            $this->actingAs($blocked)->get(route('admin.affiliators.create'))->assertStatus(403);
            $this->actingAs($blocked)->post(route('admin.affiliators.store'), $payload)->assertStatus(403);
        }
        $this->assertSame(0, DB::table('affiliate_users')->where('referral_code', 'BARU')->count());

        $super = $this->user('Super', 'SUP', 'superadmin');
        $this->actingAs($super)->get(route('admin.affiliators.create'))->assertOk();
        $this->actingAs($super)->post(route('admin.affiliators.store'), $payload)->assertRedirect();
        $this->assertSame('affiliator', DB::table('affiliate_users')->where('referral_code', 'BARU')->value('role'));

        // Superadmin juga masuk ke halaman admin lain dan sidebarnya sama dengan admin.
        $html = $this->actingAs($super)->get(route('admin.summary'))->assertOk()->getContent();
        $this->assertStringContainsString('Penarikan Saldo', $html);
        $this->assertStringNotContainsString('<span>Saldo</span>', $html);
        $this->actingAs($super)->get(route('affiliator-performance'))->assertOk();
        $this->actingAs($super)->get(route('home'))->assertRedirect(route('admin.summary'));
        $this->actingAs($super)->get(route('admin.affiliator-dashboard', 'RINA'))->assertOk();

        // Superadmin bukan affiliator, jadi tidak muncul di tabel performa.
        $codes = $this->actingAs($super)->get(route('affiliator-performance'))->viewData('rows')->pluck('referral_code')->all();
        $this->assertNotContains('SUP', $codes);
    }

    public function test_saldo_belum_ditarik_hanya_affiliator_dengan_saldo()
    {
        $this->get(route('admin.balances'))->assertRedirect('/login');
        // RINA: komisi Nov 25.000 dikurangi penarikan 10.000 = 15.000. DIMAS: 0 (tidak tampil).
        // Komisi bulan berjalan (Des) belum termasuk saldo tersedia. Kode huruf kecil ikut dihitung.
        DB::table('affiliate_commissions')->insert([
            ['source' => 'affiliate_code', 'source_id' => 'rina', 'revenue' => 80000, 'commission_rate' => 25, 'paid_at' => '2026-10-10 09:00:00'], // +20.000
        ]);
        $hidden = $this->user('Tersembunyi', 'HIDE');
        DB::table('affiliate_users')->where('id', $hidden->id)->update(['is_show_to_admin' => 0]);
        DB::table('affiliate_commissions')->insert([
            ['source' => 'affiliate_link', 'source_id' => 'HIDE', 'revenue' => 900000, 'commission_rate' => 25, 'paid_at' => '2026-10-10 09:00:00'],
        ]);
        // Penarikan melebihi komisi -> saldo minus, tidak tampil.
        DB::table('affiliate_withdrawals')->insert(['id' => 'wid-x', 'affiliate_id' => $this->dimas->id, 'amount' => 1000, 'status' => 'PENDING',
            'created_at' => '2026-12-01 10:00:00', 'updated_at' => '2026-12-01 10:00:00', 'bank_account' => '{}']);

        $res = $this->actingAs($this->admin())->get(route('admin.balances'))->assertOk();
        $rows = $res->viewData('rows');

        $this->assertSame(['RINA'], $rows->pluck('referral_code')->all());
        $this->assertEquals(35000, $rows->first()->saldo);      // 25.000 + 20.000 - 10.000
        $this->assertEquals(35000, $res->viewData('total'));
        $res->assertSee('Saldo Belum Ditarik')->assertDontSee('Tersembunyi');

        $csv = $this->actingAs($this->admin())->get(route('admin.balances', ['export' => 'csv']))->assertOk()->streamedContent();
        $this->assertStringContainsString('Rina,RINA,35000', $csv);

        $this->actingAs($this->rina)->get(route('admin.balances'))->assertStatus(403);
    }
}
