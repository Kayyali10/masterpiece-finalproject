<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bite_reports', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();

            $table->string('creature_type', 150);

            $table->dateTime('incident_date');

            $table->string('governorate', 100);
            $table->string('area', 150);
            $table->string('landmark')->nullable();

            $table->text('description');
            $table->text('symptoms')->nullable();

            $table->string('image')->nullable();

            $table->boolean('received_medical_care')
                ->default(false);

            $table->string('status', 30)
                ->default('pending');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bite_reports');
    }
};