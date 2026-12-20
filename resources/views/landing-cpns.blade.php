<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Tryout SKD CPNS | Jagotes</title>
    <meta name="description" content="Latihan SKD CPNS dengan sistem CAT dan pembahasan lengkap. Diskon affiliator sudah terpasang otomatis.">
    <link rel="icon" type="image/x-icon" href="https://jagotes.s3.ap-southeast-1.amazonaws.com/images/logo+web.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; min-height: 100vh; color: #fff; background: linear-gradient(160deg, #0A3D62 0%, #1565A8 55%, #0D2B4E 100%); display: flex; justify-content: center; padding: 28px 18px 40px; }
        .wrap { width: 100%; max-width: 440px; display: flex; flex-direction: column; gap: 16px; }
        .prof { display: flex; flex-direction: column; align-items: center; gap: 8px; text-align: center; }
        .ava { width: 84px; height: 84px; border-radius: 50%; background: #F5A623; color: #0A3D62; border: 3px solid rgba(255,255,255,.4); display: flex; align-items: center; justify-content: center; font-size: 30px; font-weight: 800; }
        .name { font-size: 22px; font-weight: 800; }
        .sub { font-size: 13px; color: rgba(255,255,255,.85); }
        .chip { font-size: 12px; font-weight: 600; background: rgba(255,255,255,.14); border-radius: 100px; padding: 5px 12px; }
        .card { background: #fff; color: #0A3D62; border-radius: 18px; padding: 16px; display: flex; flex-direction: column; gap: 10px; }
        .eyebrow { font-size: 12px; font-weight: 700; letter-spacing: .04em; color: #8A5A00; }
        .price { font-size: 20px; line-height: 1.3; font-weight: 800; }
        .muted { font-size: 13px; line-height: 1.45; color: #3C4F63; }
        .btn { min-height: 50px; border-radius: 100px; background: #F5A623; color: #0A3D62; font-weight: 800; font-size: 15px; display: flex; align-items: center; justify-content: center; text-decoration: none; border: 0; cursor: pointer; font-family: inherit; padding: 0 16px; text-align: center; }
        .btn:hover { background: #FFB93D; }
        .btn-out { background: transparent; color: #fff; border: 1.5px solid rgba(255,255,255,.6); font-weight: 700; }
        .btn-out:hover { background: rgba(255,255,255,.1); }
        .btn-dark { background: #0A3D62; color: #fff; font-weight: 700; font-size: 14px; min-height: 46px; }
        .prog { background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.18); border-radius: 18px; padding: 18px; display: flex; flex-direction: column; gap: 12px; }
        .prog h2 { font-size: 22px; line-height: 1.25; font-weight: 800; }
        .prog p { font-size: 14px; line-height: 1.5; color: rgba(255,255,255,.88); }
        .gold { font-size: 12px; font-weight: 700; color: #F5A623; letter-spacing: .04em; }
        .qhead { display: flex; justify-content: space-between; align-items: center; }
        .tag { font-size: 12px; font-weight: 700; color: #1565A8; }
        .q { font-size: 16px; font-weight: 700; line-height: 1.4; }
        .opt { min-height: 48px; text-align: left; padding: 10px 14px; border-radius: 12px; font-size: 14px; font-weight: 600; line-height: 1.35; border: 1.5px solid #C9D6E3; background: #fff; color: #0A3D62; cursor: pointer; font-family: inherit; }
        .opt:hover:not(:disabled) { border-color: #1565A8; }
        .opt.ok { border-color: #15803D; background: #E3F6E8; color: #14532D; }
        .opt.bad { border-color: #B91C1C; background: #FDE8E8; color: #7F1D1D; }
        .exp { font-size: 13px; line-height: 1.45; color: #3C4F63; background: #EEF4FA; border-radius: 12px; padding: 10px 12px; }
        .stack { display: flex; flex-direction: column; gap: 10px; }
        .score { font-size: 40px; font-weight: 800; line-height: 1; }
        .score span { font-size: 20px; color: #3C4F63; }
        .linkbtn { background: none; border: 0; color: #1565A8; font-weight: 700; font-size: 13px; min-height: 44px; cursor: pointer; font-family: inherit; }
        .others { display: flex; flex-direction: column; gap: 8px; }
        .others .eyebrow { color: rgba(255,255,255,.75); padding: 0 4px; }
        .others a { min-height: 52px; border-radius: 14px; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.15); display: flex; align-items: center; justify-content: space-between; padding: 0 16px; font-size: 14px; font-weight: 600; color: #fff; text-decoration: none; }
        .foot { text-align: center; font-size: 12px; color: rgba(255,255,255,.75); padding-top: 8px; }
        [hidden] { display: none !important; }
    </style>
</head>
<body>
@php
    $initial = mb_strtoupper(mb_substr(preg_replace('/^Kak\s+/i', '', trim($profile->name)), 0, 1));
@endphp
<div class="wrap">
    <header class="prof">
        <div class="ava" aria-hidden="true">{{ $initial }}</div>
        <h1 class="name">{{ $profile->name }}</h1>
        <div class="sub">Rekomendasi latihan SKD CPNS</div>
        <div class="chip">Affiliator Resmi Jagotes</div>
    </header>

    <section class="card" aria-label="Diskon khusus affiliator">
        <div class="eyebrow">DISKON KHUSUS AFFILIATOR</div>
        <div class="price">Diskon spesial dari {{ $profile->name }}</div>
        <div class="muted">Diskon sudah terpasang otomatis lewat link ini. Tidak perlu ketik kode.</div>
        <a class="btn track" href="{{ $checkoutUrl }}">Klaim diskon sekarang</a>
    </section>

    <section class="prog">
        <div class="gold">PROGRAM CPNS</div>
        <h2>Tryout SKD CPNS yang mirip tes aslinya</h2>
        <p>Sistem CAT, bobot nilai sama seperti BKN, plus pembahasan lengkap TWK, TIU, dan TKP.</p>
        <a class="btn btn-out track" href="{{ $tryoutUrl }}?code={{ urlencode($profile->referral_code) }}">Coba tryout gratis dulu</a>
    </section>

    {{-- Sementara disembunyikan. Hapus atribut hidden untuk menampilkan kuis lagi. --}}
    <section class="card" aria-label="Kuis 3 soal" hidden>
        <div class="qhead">
            <div class="eyebrow">COBA DULU · 3 SOAL</div>
            <div class="muted" id="progress">Soal 1 dari 3</div>
        </div>
        <div class="stack" id="qbox">
            <div class="tag" id="tag"></div>
            <div class="q" id="q"></div>
            <div class="stack" id="opts"></div>
            <div class="exp" id="exp" hidden></div>
            <button type="button" class="btn btn-dark" id="next" hidden>Soal berikutnya</button>
        </div>
        <div class="stack" id="result" hidden>
            <div class="score"><b id="score">0</b><span>/3</span></div>
            <div class="q" id="rtext"></div>
            <div class="muted">Di tes asli ada 110 soal dalam 100 menit. Klaim diskon khusus affiliator untuk tryout lengkapnya.</div>
            <a class="btn track" href="{{ $checkoutUrl }}">Klaim diskon sekarang</a>
            <button type="button" class="linkbtn" id="restart">Ulangi kuis</button>
        </div>
    </section>

    <nav class="others" aria-label="Program lainnya">
        <div class="eyebrow">PROGRAM LAINNYA</div>
        <a class="track" href="{{ url('/u/' . $profile->referral_code) }}">Lihat semua program<span aria-hidden="true">›</span></a>
    </nav>

    <div class="foot">Didukung Jagotes · Platform tryout CPNS, Kedinasan, LPDP, UTBK</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // ── Tracking: sama dengan halaman biolink (page_view dan link_click) ──
    const trackingUrl = "{{ route('linktree.track') }}";
    const affiliatorId = @json($profile->referral_code);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const key = 'jg_tracker_id_' + affiliatorId;
    let visitorToken = localStorage.getItem(key);
    let isNew = 0;
    if (!visitorToken) {
        isNew = 1;
        visitorToken = 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
            const r = Math.random() * 16 | 0;
            return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
        });
        localStorage.setItem(key, visitorToken);
    }
    const send = (type, url) => {
        const d = new FormData();
        d.append('affiliator_id', affiliatorId);
        d.append('visitor_token', visitorToken);
        d.append('is_new', isNew);
        d.append('event_type', type);
        if (url) d.append('link_url', url);
        d.append('_token', csrfToken);
        navigator.sendBeacon(trackingUrl, d);
    };
    send('page_view');
    document.querySelectorAll('a.track').forEach(a => a.addEventListener('click', () => send('link_click', a.href)));

    // ── Kuis 3 soal ──
    const quiz = [
        { tag: 'TIU · Numerik', q: 'Jika 3x + 5 = 20, berapa nilai x?', o: ['3', '5', '7', '15'], a: 1, e: '3x = 20 − 5 = 15, maka x = 15 ÷ 3 = 5.' },
        { tag: 'TWK · Pancasila', q: 'Sila ke-3 Pancasila berbunyi...', o: ['Kemanusiaan yang adil dan beradab', 'Persatuan Indonesia', 'Keadilan sosial bagi seluruh rakyat Indonesia', 'Ketuhanan Yang Maha Esa'], a: 1, e: 'Sila ke-3 adalah Persatuan Indonesia.' },
        { tag: 'TIU · Verbal', q: 'Antonim kata "efisien" adalah...', o: ['Hemat', 'Cepat', 'Boros', 'Tepat'], a: 2, e: 'Efisien berarti hemat tenaga, waktu, atau biaya. Lawannya adalah boros.' },
    ];
    let step = 0, score = 0;
    const $ = id => document.getElementById(id);
    function render() {
        if (step >= quiz.length) {
            $('qbox').hidden = true; $('result').hidden = false;
            $('progress').textContent = 'Selesai';
            $('score').textContent = score;
            $('rtext').textContent = score === 3 ? 'Sempurna! Kamu siap naik level ke soal standar ujian.'
                : score === 2 ? 'Bagus, tinggal sedikit lagi. Latihan rutin akan menutup celahnya.'
                : 'Tidak apa-apa, di sinilah tryout membantu. Mulai dari yang dasar.';
            return;
        }
        const q = quiz[step];
        $('qbox').hidden = false; $('result').hidden = true;
        $('progress').textContent = 'Soal ' + (step + 1) + ' dari ' + quiz.length;
        $('tag').textContent = q.tag; $('q').textContent = q.q;
        $('exp').hidden = true; $('next').hidden = true;
        $('next').textContent = step === quiz.length - 1 ? 'Lihat skor' : 'Soal berikutnya';
        $('opts').replaceChildren(...q.o.map((label, i) => {
            const b = document.createElement('button');
            b.type = 'button'; b.className = 'opt'; b.textContent = label;
            b.addEventListener('click', () => {
                $('opts').querySelectorAll('.opt').forEach((x, j) => {
                    x.disabled = true;
                    if (j === q.a) x.classList.add('ok'); else if (j === i) x.classList.add('bad');
                });
                if (i === q.a) score++;
                $('exp').textContent = q.e; $('exp').hidden = false; $('next').hidden = false;
            });
            return b;
        }));
    }
    $('next').addEventListener('click', () => { step++; render(); });
    $('restart').addEventListener('click', () => { step = 0; score = 0; render(); });
    render();
});
</script>
</body>
</html>
