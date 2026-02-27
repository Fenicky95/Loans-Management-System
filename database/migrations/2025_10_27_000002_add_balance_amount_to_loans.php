<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('loans')) {
            return;
        }
        Schema::table('loans', function (Blueprint $table) {
            if (!Schema::hasColumn('loans', 'balance_amount')) {
                $table->decimal('balance_amount', 12, 2)->nullable()->after('grand_total');
            }
        });

        // Initialize existing rows: set balance_amount = grand_total if null
        try {
            DB::table('loans')->whereNull('balance_amount')->update([
                'balance_amount' => DB::raw('COALESCE(grand_total, total)')
            ]);
        } catch (\Throwable $e) {
            // Ignore if DB driver doesn't support the expression; best effort fallback
            try {
                $rows = DB::table('loans')->get(['id','grand_total','total','balance_amount']);
                foreach ($rows as $row) {
                    if ($row->balance_amount === null) {
                        DB::table('loans')->where('id', $row->id)->update([
                            'balance_amount' => $row->grand_total ?? $row->total ?? 0
                        ]);
                    }
                }
            } catch (\Throwable $e2) {
                // swallow
            }
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('loans')) return;
        if (Schema::hasColumn('loans', 'balance_amount')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->dropColumn('balance_amount');
            });
        }
    }
};
