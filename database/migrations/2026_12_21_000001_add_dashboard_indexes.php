<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Index untuk query halaman /dashboard (dan /home) affiliator.
 *
 * Tabel platform (users, affiliate_commissions, transactions, dst.) bukan milik
 * repo ini, jadi migration ini defensif: dilewati kalau tabel/kolom tidak ada
 * atau index bernama sama sudah ada, dan kegagalan satu index tidak
 * menghentikan deploy. Hanya berjalan di MySQL; ALGORITHM=INPLACE, LOCK=NONE
 * dipakai supaya tabel besar (users ~430 ribu baris) tidak terkunci.
 */
class AddDashboardIndexes extends Migration
{
    /** tabel => [nama index => kolom] */
    private function indexes(): array
    {
        return [
            'users' => [
                'idx_users_ref_created'  => ['referenced_by', 'created_at'],
                'idx_users_ref_tryout'   => ['referenced_by', 'last_tryout_at'],
                'idx_users_user_id'      => ['user_id'],
            ],
            'affiliate_commissions' => [
                'idx_comm_source_paid'   => ['source_id', 'paid_at'],
                'idx_comm_tenant_paid'   => ['tenant_organization', 'paid_at'],
                'idx_comm_transaction'   => ['transaction_ref'],
            ],
            'transactions' => [
                'idx_trx_reference'      => ['reference'],
                'idx_trx_user'           => ['user_id'],
            ],
            'affiliate_withdrawals' => [
                'idx_wd_affiliate'       => ['affiliate_id'],
            ],
            'affiliate_time_dimensions' => [
                'idx_time_start'         => ['start_date'],
            ],
        ];
    }

    public function up()
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->indexes() as $table => $indexes) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $name => $columns) {
                if (!Schema::hasColumns($table, $columns) || $this->hasIndex($table, $name)) {
                    continue;
                }

                $cols = implode(', ', array_map(fn ($c) => "`$c`", $columns));
                try {
                    DB::statement("ALTER TABLE `$table` ADD INDEX `$name` ($cols), ALGORITHM=INPLACE, LOCK=NONE");
                } catch (\Throwable $e) {
                    Log::warning("Gagal membuat index $name pada $table: " . $e->getMessage());
                }
            }
        }
    }

    public function down()
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        foreach ($this->indexes() as $table => $indexes) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach (array_keys($indexes) as $name) {
                if ($this->hasIndex($table, $name)) {
                    DB::statement("ALTER TABLE `$table` DROP INDEX `$name`");
                }
            }
        }
    }

    private function hasIndex(string $table, string $name): bool
    {
        return count(DB::select("SHOW INDEX FROM `$table` WHERE Key_name = ?", [$name])) > 0;
    }
}
