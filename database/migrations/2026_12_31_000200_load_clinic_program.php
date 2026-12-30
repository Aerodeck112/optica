<?php

use App\Support\Program\ClinicProgram;
use Illuminate\Database\Migrations\Migration;

/** D-031: loads the doctors' basic weekly program given by the clinic (idempotent, never overwrites). */
return new class extends Migration
{
    public function up(): void
    {
        (new ClinicProgram)->load();
    }

    public function down(): void {}
};
