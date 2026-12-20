@extends('layouts.app')

@section('css')
<style>
  .db { color: #0F2A43; }
  .db h1, .db h2 { margin: 0; }
  .db-head { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; margin-bottom: 18px; }
  .db-head h1 { font-size: 24px; font-weight: 800; }
  .db-head p { margin: 2px 0 0; font-size: 14px; color: #4A5F75; }
  .db-select { min-height: 44px; border: 1px solid #C9D6E3; border-radius: 10px; padding: 0 14px; font-weight: 600; background: #fff; }
  .db-hero { background: linear-gradient(135deg, #0A3D62, #1565A8); color: #fff; border-radius: 18px; padding: 22px 24px; display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between; margin-bottom: 16px; }
  .db-eyebrow { font-size: 12px; font-weight: 700; letter-spacing: .04em; color: #F5C469; }
  .db-hero .url { font-size: 20px; font-weight: 800; word-break: break-all; }
  .db-hero .hint { font-size: 13px; color: rgba(255,255,255,.88); }
  .db-btn { min-height: 46px; padding: 0 20px; border-radius: 100px; border: 0; background: #F5A623; color: #0A3D62; font-weight: 800; font-size: 14px; cursor: pointer; display: inline-flex; align-items: center; text-decoration: none; }
  .db-btn.out { background: transparent; color: #fff; border: 1.5px solid rgba(255,255,255,.6); font-weight: 700; }
  .db-btn.dark { background: #0A3D62; color: #fff; }
  .db-grid4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; margin-bottom: 16px; }
  .db-grid2 { display: grid; grid-template-columns: minmax(0, 1.4fr) minmax(0, 1fr); gap: 16px; margin-bottom: 16px; }
  .db-grid2b { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.6fr); gap: 16px; }
  .db-card { background: #fff; border: 1px solid #E1E8F0; border-radius: 16px; padding: 18px 20px; }
  .db-card h2 { font-size: 16px; font-weight: 800; margin-bottom: 12px; }
  .db-label { font-size: 13px; font-weight: 600; color: #4A5F75; }
  .db-num { font-size: 26px; font-weight: 800; }
  .db-delta { font-size: 12px; font-weight: 600; }
  .db-delta.up { color: #14633A; } .db-delta.down { color: #8A1F1F; } .db-delta.flat { color: #4A5F75; }
  .db-bar { height: 12px; border-radius: 6px; background: #E8EEF5; margin: 4px 0 12px; }
  .db-bar > i { display: block; height: 12px; border-radius: 6px; background: #1565A8; }
  .db-bar.gold > i { background: #F5A623; }
  .db-row { display: flex; justify-content: space-between; gap: 8px; font-size: 13px; font-weight: 600; }
  .db-note { font-size: 13px; line-height: 1.45; color: #3C4F63; background: #FFF6E3; border-radius: 10px; padding: 10px 12px; }
  .db-table { width: 100%; font-size: 13px; border-collapse: collapse; }
  .db-table th { text-align: left; color: #4A5F75; font-size: 12px; padding: 0 0 8px; border-bottom: 1px solid #E1E8F0; }
  .db-table td { padding: 10px 0; border-bottom: 1px solid #F0F3F7; }
  .db-table .r { text-align: right; font-weight: 700; }
  .db-muted { font-size: 13px; color: #3C4F63; }
  .db-empty { padding: 12px 0; color: #4A5F75; font-size: 13px; }
  .db-loading { display: flex; align-items: center; gap: 10px; padding: 10px 14px; margin-bottom: 16px; border-radius: 12px; background: #EEF4FA; color: #0A3D62; font-size: 13px; font-weight: 600; }
  .db-loading[hidden] { display: none; }
  .db-spin { width: 18px; height: 18px; border-radius: 50%; border: 3px solid #C9D6E3; border-top-color: #1565A8; animation: db-spin .8s linear infinite; flex: none; }
  .db-error { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 10px 14px; margin-bottom: 16px; border-radius: 12px; background: #FDE8E8; color: #7F1D1D; font-size: 13px; font-weight: 600; }
  .db-error[hidden] { display: none; }
  .db-error button { min-height: 36px; padding: 0 14px; border-radius: 100px; border: 0; background: #7F1D1D; color: #fff; font-weight: 700; cursor: pointer; }
  .db-data.is-loading .sk { color: transparent !important; background: linear-gradient(90deg, #E8EEF5 25%, #F5F8FB 50%, #E8EEF5 75%); background-size: 200% 100%; animation: db-shimmer 1.2s ease-in-out infinite; border-radius: 6px; user-select: none; }
  .db-data.is-loading .sk * { color: transparent !important; }
  .db-data.is-loading .db-delta.sk { display: inline-block; min-width: 110px; min-height: 14px; }
  .db-data.is-loading .db-num.sk { display: inline-block; min-width: 90px; min-height: 32px; }
  .db-data.is-loading .db-bar > i { width: 0 !important; }
  .db-data.is-loading #tierBar { background: transparent; }
  .db-sk-line { height: 14px; margin: 8px 0 16px; border-radius: 6px; background: linear-gradient(90deg, #E8EEF5 25%, #F5F8FB 50%, #E8EEF5 75%); background-size: 200% 100%; animation: db-shimmer 1.2s ease-in-out infinite; }
  @keyframes db-spin { to { transform: rotate(360deg); } }
  @keyframes db-shimmer { 0% { background-position: 200% 0; } 100% { background-position: -200% 0; } }
  @media (prefers-reduced-motion: reduce) { .db-spin, .db-sk-line, .db-data.is-loading .sk { animation: none; } }
  @media (max-width: 991px) { .db-grid4 { grid-template-columns: repeat(2, minmax(0, 1fr)); } .db-grid2, .db-grid2b { grid-template-columns: 1fr; } }
</style>
@stop

@section('content')
<section class="db">
  <div class="db-head">
    <div>
      <h1>Halo, {{ $name }}</h1>
      <p>Ringkasan performa promosi kamu</p>
    </div>
    <div>
      <label for="periode" class="db-label me-2">Periode</label>
      <select id="periode" class="db-select">
        @foreach($periods as $p)
          <option value="{{ $p->id }}" data-start="{{ \Carbon\Carbon::parse($p->start_date)->toDateString() }}" data-end="{{ \Carbon\Carbon::parse($p->end_date)->toDateString() }}">{{ $p->nama_periode }}</option>
        @endforeach
      </select>
    </div>
  </div>

  <div class="db-hero">
    <div>
      <div class="db-eyebrow">LINK PROMOSI UTAMA · CPNS</div>
      <div class="url" id="landingUrl">{{ $landingUrl }}</div>
      <div class="hint">Tempel di bio TikTok. Pembeli diarahkan ke halaman langganan, diskonmu terpasang otomatis.</div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <button type="button" class="db-btn" id="btnCopy">Salin link</button>
      <a class="db-btn out" href="{{ $biolinkUrl }}" target="_blank" rel="noopener">Biolink lengkap</a>
    </div>
  </div>

  <div id="dbStatus" class="db-empty" hidden></div>
  <div id="dbLoading" class="db-loading" role="status" aria-live="polite" hidden><span class="db-spin" aria-hidden="true"></span><span id="dbLoadingText">Memuat data...</span></div>
  <div id="dbError" class="db-error" role="alert" hidden><span id="dbErrorText">Gagal memuat data.</span><button type="button" id="btnRetry">Coba lagi</button></div>

  <div class="db-data is-loading" id="dbData" aria-busy="true">
  <div class="db-grid4">
    <div class="db-card"><div class="db-label">Estimasi komisi</div><div class="db-num sk" id="komisi">-</div><div class="db-delta sk" id="komisiDelta"></div></div>
    <div class="db-card"><div class="db-label">Pendaftar baru</div><div class="db-num sk" id="newUsers">-</div><div class="db-delta sk" id="newUsersDelta"></div></div>
    <div class="db-card"><div class="db-label">Ikut tryout</div><div class="db-num sk" id="tryout">-</div><div class="db-delta sk" id="tryoutDelta"></div></div>
    <div class="db-card"><div class="db-label">Beli premium</div><div class="db-num sk" id="premium">-</div><div class="db-delta sk" id="premiumDelta"></div></div>
  </div>

  <div class="db-grid2">
    <div class="db-card">
      <h2>Dari klik sampai beli</h2>
      <div id="funnel"><div class="db-sk-line"></div><div class="db-sk-line"></div><div class="db-sk-line"></div><div class="db-sk-line"></div><div class="db-sk-line"></div></div>
      <div class="db-muted mt-2">Kunjungan dan klik dari halaman biolink dan landing kamu. Pendaftar, tryout, dan pembeli dihitung dari kode referralmu, bukan per pengunjung, jadi persentasenya perkiraan kasar.</div>
    </div>
    <div class="db-card">
      <h2 id="tierTitle" class="sk">Tier - · bagi hasil -%</h2>
      <div class="db-bar gold"><i id="tierBar" style="width:0"></i></div>
      <div class="db-muted sk" id="tierText">0 / 0 poin. Tinggal 0 poin lagi.</div>
      <div class="mt-3 pt-3 border-top sk">
        <div class="db-row"><span>User baru <span id="pUsers"></span> × 1</span><b id="pUsersPts">-</b></div>
        <div class="db-row mt-2"><span>Ikut tryout <span id="pTryout"></span> × 3</span><b id="pTryoutPts">-</b></div>
        <div class="db-row mt-2"><span>Beli premium <span id="pPremium"></span> × 30</span><b id="pPremiumPts">-</b></div>
      </div>
    </div>
  </div>

  <div class="db-grid2b">
    <div class="db-card">
      <h2>Saldo</h2>
      <div class="db-label">Bisa ditarik</div>
      <div class="db-num sk" id="saldo">-</div>
      <div class="db-muted my-2 sk">Pending bulan ini: <b id="saldoPending">-</b></div>
      <a class="db-btn dark" href="{{ route('saldo') }}">Tarik saldo</a>
    </div>
    <div class="db-card">
      <div class="d-flex justify-content-between align-items-baseline">
        <h2>Transaksi terbaru</h2>
        <a href="{{ route('transaksi') }}" class="small fw-bold">Lihat semua</a>
      </div>
      <table class="db-table">
        <thead><tr><th>Pembeli</th><th>Paket</th><th>Tanggal</th><th class="r">Komisi</th></tr></thead>
        <tbody id="trx"><tr><td colspan="4"><div class="db-sk-line"></div><div class="db-sk-line"></div><div class="db-sk-line"></div></td></tr></tbody>
      </table>
    </div>
  </div>
  </div>
</section>
@endsection

@section('js')
<script>
(function () {
  var rp = function (n) { return 'Rp' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
  var $ = function (id) { return document.getElementById(id); };
  var esc = function (s) { var d = document.createElement('div'); d.textContent = s == null ? '' : s; return d.innerHTML; };

  function delta(el, cur, prev, money) {
    var d = cur - prev, cls = d > 0 ? 'up' : (d < 0 ? 'down' : 'flat');
    var txt;
    if (prev === 0) { txt = cur === 0 ? 'Sama dengan periode lalu' : 'Baru, periode lalu 0'; cls = cur === 0 ? 'flat' : 'up'; }
    else { var pct = Math.round(d / prev * 100); txt = (d >= 0 ? '+' : '') + pct + '% dari periode lalu'; }
    el.className = 'db-delta ' + cls; el.textContent = txt;
  }

  function funnelRow(label, value, base, note) {
    var pct = base > 0 ? Math.min(100, value / base * 100) : 0;
    return '<div class="db-row"><span>' + esc(label) + '</span><span>' + value.toLocaleString('id-ID') + (note ? ' · ' + note : '') + '</span></div>' +
           '<div class="db-bar"><i style="width:' + pct + '%"></i></div>';
  }

  function render(d) {
    var c = d.current, p = d.previous, f = d.funnel;
    $('komisi').textContent = rp(c.komisi); delta($('komisiDelta'), c.komisi, p.komisi);
    $('newUsers').textContent = c.new_users; delta($('newUsersDelta'), c.new_users, p.new_users);
    $('tryout').textContent = c.tryout; delta($('tryoutDelta'), c.tryout, p.tryout);
    $('premium').textContent = c.premium; delta($('premiumDelta'), c.premium, p.premium);

    var base = f.visits, pc = function (v, b) { return b > 0 ? (v / b * 100).toFixed(1).replace('.', ',') + '%' : '-'; };
    $('funnel').innerHTML =
      funnelRow('Kunjungan halaman', f.visits, base, f.visitors.toLocaleString('id-ID') + ' pengunjung unik') +
      funnelRow('Klik checkout', f.checkout_clicks, base, pc(f.checkout_clicks, base)) +
      funnelRow('Daftar akun', f.signups, base, pc(f.signups, f.checkout_clicks) + ' dari klik') +
      funnelRow('Ikut tryout', f.tryout, base, pc(f.tryout, f.signups) + ' dari daftar') +
      funnelRow('Beli premium', f.premium, base, pc(f.premium, f.signups) + ' dari daftar');

    $('tierTitle').textContent = 'Tier ' + c.tier + ' · bagi hasil ' + c.percent + '%';
    $('tierBar').style.width = (c.next_tier_points ? Math.min(100, c.points / c.next_tier_points * 100) : 100) + '%';
    $('tierText').innerHTML = c.next_tier_points
      ? c.points + ' / ' + c.next_tier_points + ' poin. Tinggal <b>' + c.points_to_next + ' poin</b> lagi untuk naik tier.'
      : c.points + ' poin. Kamu sudah di tier tertinggi.';
    $('pUsers').textContent = c.new_users; $('pUsersPts').textContent = c.new_users;
    $('pTryout').textContent = c.tryout; $('pTryoutPts').textContent = c.tryout * 3;
    $('pPremium').textContent = c.premium; $('pPremiumPts').textContent = c.premium * 30;

    $('saldo').textContent = rp(d.saldo.tersedia);
    $('saldoPending').textContent = rp(d.saldo.pending);

    $('trx').innerHTML = d.transaksi.length ? d.transaksi.map(function (t) {
      return '<tr><td>' + esc(t.buyer) + '</td><td>' + esc(t.product) + '</td><td>' + esc((t.paid_at || '').substring(0, 10)) + '</td><td class="r">' + rp(t.komisi) + '</td></tr>';
    }).join('') : '<tr><td colspan="4" class="db-empty">Belum ada transaksi.</td></tr>';
  }

  var SK_FUNNEL = '<div class="db-sk-line"></div><div class="db-sk-line"></div><div class="db-sk-line"></div><div class="db-sk-line"></div><div class="db-sk-line"></div>';
  var SK_TRX = '<tr><td colspan="4"><div class="db-sk-line"></div><div class="db-sk-line"></div><div class="db-sk-line"></div></td></tr>';
  var reqId = 0;

  // Selama data dimuat: angka lama disamarkan jadi kerangka berkilau, supaya tidak terbaca sebagai hasil periode baru.
  function setLoading(on, label) {
    var data = $('dbData');
    data.classList.toggle('is-loading', on);
    data.setAttribute('aria-busy', on ? 'true' : 'false');
    $('dbLoading').hidden = !on;
    $('periode').disabled = on;
    if (on) {
      $('dbLoadingText').textContent = 'Memuat data' + (label ? ' ' + label : '') + '...';
      $('funnel').innerHTML = SK_FUNNEL;
      $('trx').innerHTML = SK_TRX;
    }
  }

  function load() {
    var o = $('periode').selectedOptions[0];
    $('dbError').hidden = true;
    if (!o) { $('dbStatus').hidden = false; $('dbStatus').textContent = 'Belum ada periode.'; setLoading(false); return; }
    $('dbStatus').hidden = true;
    var id = ++reqId;
    setLoading(true, o.textContent.trim());
    var q = new URLSearchParams({ start_date: o.dataset.start, end_date: o.dataset.end });
    fetch("{{ route('dashboard.data') }}?" + q, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (d) { if (id !== reqId) return; render(d); setLoading(false); })
      .catch(function () {
        if (id !== reqId) return;
        // Tetap tampilkan kerangka (bukan angka kosong atau lama) dan beri tombol coba lagi.
        $('dbLoading').hidden = true;
        $('periode').disabled = false;
        $('dbError').hidden = false;
        $('dbErrorText').textContent = 'Gagal memuat data periode ini.';
      });
  }

  $('periode').addEventListener('change', load);
  $('btnRetry').addEventListener('click', load);
  $('btnCopy').addEventListener('click', function () {
    var b = this;
    navigator.clipboard.writeText($('landingUrl').textContent.trim()).then(function () {
      b.textContent = 'Tersalin!'; setTimeout(function () { b.textContent = 'Salin link'; }, 2000);
    });
  });
  load();
})();
</script>
@endsection
