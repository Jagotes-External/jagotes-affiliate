<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LinkTreeController extends Controller
{
    private $defaultCategories = ['LPDP', 'CPNS', 'PPPK', 'KEDINASAN'];

    // 1. Halaman Dashboard Pengaturan
    public function settings()
    {
        $affiliate = \App\Models\AffiliateUser::where('id', auth()->id())->first();
        
        // Ambil pengaturan yang ada, jika kosong gunakan default
        $savedSort = $affiliate->linktree_sort ?? [];

        // Gabungkan jika ada kategori default baru di sistem yang belum tersimpan di data user
        $activeCategories = array_intersect($savedSort, $this->defaultCategories);
        $inactiveCategories = array_diff($this->defaultCategories, $savedSort);

        // Satukan kembali agar semua opsi master kategori muncul di halaman pengaturan
        $categories = array_merge($activeCategories, $inactiveCategories);

        return view('page.overview.setting-biolink', compact('categories', 'savedSort'));
    }

    // 2. Aksi Simpan Urutan (Dipanggil via AJAX / POST Form)
    public function saveSettings(Request $request)
    {
        // Request berupa array murni hasil sort, contoh: ['CPNS', 'LPDP']
        // (Kategori yang dicentang/aktif saja yang dikirim ke sini)
        $sortedItems = $request->input('categories', []); 

        $affiliate = \App\Models\AffiliateUser::where('id', auth()->id())->first();
        
        // Karena kita menggunakan Model Casting 'array', 
        // kita langsung masukkan saja array PHP-nya. Laravel yang mengurus teksnya di DB.
        $affiliate->linktree_sort = $sortedItems;
        $affiliate->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Pengaturan tampilan berhasil diperbarui!'
        ]);
    }


    public function showPublicBiolink($referral_code)
    {
        // Sementara semua biolink dialihkan ke landing page CPNS.
        // Matikan dengan BIOLINK_REDIRECT_TO_CPNS=false di .env (tanpa deploy kode).
        if (config('services.jagotes.biolink_redirect_cpns')) {
            return redirect()->route('landing.cpns', array_merge(['referral_code' => $referral_code], request()->query()));
        }

       
        $profile = \App\Models\AffiliateUser
            ::where('referral_code', $referral_code)
            ->firstOrFail();
        // $profile->name, tagline, logo_url, socials (JSON array)
        // socials: [['platform' => 'instagram', 'url' => '...']]

        $sortedActiveCategories = $profile->linktree_sort ?? ['CPNS', 'PPPK','KEDINASAN'];

        $categoriesData =  \App\Models\LinktreeCategory::with([
            'links' => fn($q) => $q->where('is_active', true)->orderBy('sort_order')
        ])->orderBy('sort_order')
        ->whereIn('name', $sortedActiveCategories)
        ->get();


        $categories = $categoriesData->sortBy(function ($category) use ($sortedActiveCategories) {
            return array_search($category->name, $sortedActiveCategories); // Sesuaikan $category->name dengan kolom nama kategori Anda
        })->values();

        return view('linktree', compact('profile', 'categories'));
    }

    /**
     * Landing page affiliator program CPNS: /u/{referral_code}/cpns
     * Untuk trafik TikTok (live dan video). Tombol checkout membawa ?code=.
     */
    public function showCpnsLanding($referral_code)
    {
        $profile = \App\Models\AffiliateUser::where('referral_code', $referral_code)->firstOrFail();

        $withCode = function (string $url) use ($profile) {
            $sep = str_contains($url, '?') ? '&' : '?';
            return $url . $sep . 'code=' . urlencode($profile->referral_code);
        };

        $checkoutUrl = $withCode(config('services.jagotes.cpns_checkout_url'));
        $tryoutUrl = config('services.jagotes.cpns_tryout_gratis_url');
        $price = config('services.jagotes.cpns_price');

        return view('landing-cpns', compact('profile', 'checkoutUrl', 'tryoutUrl', 'price'));
    }

    public function trackAnalytics(Request $request)
    {
        $data = $request->validate([
            'affiliator_id' => 'required|string|max:64',
            'visitor_token' => 'required|string|max:64',
            'is_new'        => 'nullable',
            'event_type'    => 'nullable|in:page_view,link_click',
            'link_url'      => 'nullable|string|max:2048',
        ]);

        try {
            \App\Models\LinktreeEvent::create([
                'affiliator_id' => $data['affiliator_id'],
                'visitor_token' => $data['visitor_token'],
                'is_new'        => in_array($request->input('is_new'), [1, '1', true, 'true'], true),
                'event_type'    => $data['event_type'] ?? 'page_view',
                'link_url'      => $data['link_url'] ?? null,
                'event_date'    => now()->toDateString(),
            ]);
        } catch (\Exception $e) {
            Log::error('Gagal menyimpan tracking linktree: ' . $e->getMessage());
        }

        return response()->json(['status' => 'ok']);
    }
}
