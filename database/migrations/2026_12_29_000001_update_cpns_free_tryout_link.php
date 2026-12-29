<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpdateCpnsFreeTryoutLink extends Migration
{
    private const OLD_URL = 'https://portal-cpns.jagotes.id/simulasi-nasional';
    private const NEW_URL = 'https://portal-cpns.jagotes.id/tryout/gratis';

    public function up()
    {
        $this->replace(self::OLD_URL, self::NEW_URL);
    }

    public function down()
    {
        $this->replace(self::NEW_URL, self::OLD_URL);
    }

    private function replace(string $from, string $to): void
    {
        // Tabel linktree berasal dari database platform, bisa tidak ada di lokal/test.
        if (! Schema::hasTable('linktree_links')) {
            return;
        }

        DB::table('linktree_links')
            ->where('title', 'Free Tryout SKD CPNS')
            ->where('url', $from)
            ->update(['url' => $to]);
    }
}
