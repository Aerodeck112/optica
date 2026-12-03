<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cheia programului de la recepție care trimite pozele camerelor pentru ecranul Lounge (doar hash-ul). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('display_screens', function (Blueprint $table) {
            $table->string('camera_agent_hash', 64)->nullable()->after('device_token_hash');
        });
    }

    public function down(): void
    {
        Schema::table('display_screens', function (Blueprint $table) {
            $table->dropColumn('camera_agent_hash');
        });
    }
};
