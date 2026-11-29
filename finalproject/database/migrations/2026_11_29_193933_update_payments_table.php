
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('payments')
            ->select('transaction_reference')
            ->whereNotNull('transaction_reference')
            ->groupBy('transaction_reference')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicates) {

            throw new \RuntimeException(
                'Duplicate payment references must be corrected first.'
            );
        }

        Schema::table('payments', function (Blueprint $table) {

            $table->unique('transaction_reference');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {

            $table->dropUnique(['transaction_reference']);
        });
    }
};
