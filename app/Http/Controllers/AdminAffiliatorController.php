<?php

namespace App\Http\Controllers;

use App\Models\AffiliateUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Admin membuat akun affiliator. Role selalu 'affiliator' dan is_show_to_admin = 1 (default kolom).
 */
class AdminAffiliatorController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'admin']);
    }

    public function create()
    {
        return view('admin.affiliator_create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:affiliate_users,email'],
            // Kode dipakai di URL (/u/{kode}) dan sebagai source_id komisi, jadi dibatasi karakter aman.
            'referral_code' => [
                'required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_-]+$/',
                'unique:affiliate_users,referral_code',
                // Kode organisasi B2B juga dipakai sebagai source_id komisi; jangan bentrok.
                function ($attribute, $value, $fail) {
                    if (in_array(strtolower(trim($value)), array_map('strtolower', $this->reservedCodes()), true)) {
                        $fail('Kode referral ini dicadangkan untuk organisasi.');
                    }
                },
            ],
            'commission' => ['required', 'numeric', 'min:0', 'max:100'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ], [
            'referral_code.regex' => 'Kode hanya boleh huruf, angka, strip (-), dan garis bawah (_).',
            'referral_code.unique' => 'Kode referral sudah dipakai.',
            'email.unique' => 'Email sudah terdaftar.',
        ]);

        $password = $data['password'] ?? null;
        $generated = false;
        if ($password === null || $password === '') {
            $password = Str::random(12);
            $generated = true;
        }

        $user = new AffiliateUser();
        $attributes = [
            'name' => trim($data['name']),
            'email' => strtolower(trim($data['email'])),
            'password' => Hash::make($password),
            'role' => 'affiliator',
            'referral_code' => $data['referral_code'],
        ];
        if (Schema::hasColumn('affiliate_users', 'commission')) {
            $attributes['commission'] = $data['commission'];
        }
        $user->forceFill($attributes)->save();

        return redirect()->route('admin.affiliators.create')->with('created', [
            'name' => $user->name,
            'email' => $user->email,
            'referral_code' => $user->referral_code,
            'password' => $generated ? $password : null, // hanya ditampilkan sekali jika dibuat otomatis
        ]);
    }

    /** Kode organisasi (partner/B2B) yang tidak boleh dipakai sebagai kode affiliator. */
    private function reservedCodes(): array
    {
        $codes = DB::table('affiliate_users')->whereNotNull('organization')->pluck('organization')->all();

        if (Schema::hasTable('multi_tenant_sites')) {
            $codes = array_merge($codes, DB::table('multi_tenant_sites')->whereNotNull('organization')->pluck('organization')->all());
        }

        return array_values(array_unique(array_filter($codes)));
    }
}
