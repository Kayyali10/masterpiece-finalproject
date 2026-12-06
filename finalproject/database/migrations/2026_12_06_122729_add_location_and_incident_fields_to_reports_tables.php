
<?php
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('creature_reports', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)
                ->nullable()
                ->after('landmark');

            $table->decimal('longitude', 10, 7)
                ->nullable()
                ->after('latitude');

            $table->dateTime('observed_at')
                ->nullable()
                ->after('creature_type');
        });

        Schema::table('bite_reports', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)
                ->nullable()
                ->after('landmark');

            $table->decimal('longitude', 10, 7)
                ->nullable()
                ->after('latitude');

            $table->boolean('received_medical_care')
                ->nullable()
                ->default(null)
                ->change();
        });
    }

    public function down(): void
    {
        Schema::table('creature_reports', function (Blueprint $table) {
            $table->dropColumn([
                'latitude',
                'longitude',
                'observed_at'
            ]);
        });

        DB::table('bite_reports')
            ->whereNull('received_medical_care')
            ->update(['received_medical_care' => false]);

        Schema::table('bite_reports', function (Blueprint $table) {
            $table->dropColumn([
                'latitude',
                'longitude'
            ]);

            $table->boolean('received_medical_care')
                ->nullable(false)
                ->default(false)
                ->change();
        });
    }
};
