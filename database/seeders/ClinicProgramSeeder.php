<?php

namespace Database\Seeders;

use App\Support\Program\ClinicProgram;
use Illuminate\Database\Seeder;

/** The doctors' basic weekly program (D-031); on a fresh install the locations exist only after SiteContentSeeder. */
class ClinicProgramSeeder extends Seeder
{
    public function run(): void
    {
        (new ClinicProgram)->load();
    }
}
