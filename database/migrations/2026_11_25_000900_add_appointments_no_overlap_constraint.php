<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    /**
     * Add the PostgreSQL exclusion constraint that makes double booking impossible.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            Log::warning('Skipping appointments_no_overlap: btree_gist exclusion constraints require PostgreSQL.');

            return;
        }

        try {
            DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');
        } catch (Throwable $exception) {
            Log::warning('Skipping appointments_no_overlap: could not enable btree_gist.', [
                'error' => $exception->getMessage(),
            ]);

            return;
        }

        $hasExtension = DB::selectOne("SELECT 1 FROM pg_extension WHERE extname = 'btree_gist'");

        if ($hasExtension === null) {
            Log::warning('Skipping appointments_no_overlap: the btree_gist extension is not installed.');

            return;
        }

        DB::statement(<<<'SQL'
            ALTER TABLE appointments
            ADD CONSTRAINT appointments_no_overlap
            EXCLUDE USING gist (
                barber_id WITH =,
                tsrange(appointment_date + start_time, appointment_date + end_time) WITH &&
            )
            WHERE (status NOT IN ('cancelled', 'no_show'))
        SQL);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE appointments DROP CONSTRAINT IF EXISTS appointments_no_overlap');
    }
};
