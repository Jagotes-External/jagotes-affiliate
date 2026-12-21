<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda apakah seorang affiliator ditampilkan di halaman admin (Ringkasan, Affiliator
 * Performance, Penarikan Saldo). Default 1 (tampil); set 0 untuk menyembunyikan.
 */
class AddIsShowToAdminToAffiliateUsers extends Migration
{
    public function up()
    {
        if (Schema::hasTable('affiliate_users') && !Schema::hasColumn('affiliate_users', 'is_show_to_admin')) {
            Schema::table('affiliate_users', function (Blueprint $table) {
                $table->boolean('is_show_to_admin')->default(1);
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('affiliate_users', 'is_show_to_admin')) {
            Schema::table('affiliate_users', function (Blueprint $table) {
                $table->dropColumn('is_show_to_admin');
            });
        }
    }
}
