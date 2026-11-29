<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        DB::statement(<<<'SQL'
ALTER TABLE projects ALTER COLUMN event_subject_id DROP NOT NULL,
 ADD COLUMN team varchar(150), ADD COLUMN team_size integer,
 ADD COLUMN stack varchar(500), ADD COLUMN license varchar(50),
 ADD COLUMN carrera_id bigint REFERENCES carreras(id),
 ADD COLUMN event_id bigint REFERENCES events(id),
 ADD COLUMN author_id bigint REFERENCES users(id),
 ADD COLUMN open_source boolean NOT NULL DEFAULT false,
 ADD COLUMN evaluation boolean NOT NULL DEFAULT true
SQL);
    }
    public function down(): void {
        DB::statement('ALTER TABLE projects ALTER COLUMN event_subject_id SET NOT NULL, DROP COLUMN team, DROP COLUMN team_size, DROP COLUMN stack, DROP COLUMN license, DROP COLUMN carrera_id, DROP COLUMN event_id, DROP COLUMN author_id, DROP COLUMN open_source, DROP COLUMN evaluation');
    }
};
