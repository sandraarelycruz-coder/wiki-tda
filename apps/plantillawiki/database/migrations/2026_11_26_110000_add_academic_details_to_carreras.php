<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::statement(<<<'SQL'
ALTER TABLE carreras
    ADD COLUMN facultad varchar(100),
    ADD COLUMN referente varchar(150),
    ADD COLUMN correo varchar(255),
    ADD COLUMN modalidad varchar(40),
    ADD COLUMN semestres smallint,
    ADD COLUMN descripcion text,
    ADD COLUMN en_revision boolean NOT NULL DEFAULT false,
    ADD COLUMN visible_fesol boolean NOT NULL DEFAULT true,
    ADD COLUMN wiki_habilitada boolean NOT NULL DEFAULT false,
    ADD COLUMN wiki_category_id bigint REFERENCES wiki_categories(id) ON DELETE SET NULL,
    ADD COLUMN plan_path varchar(255)
SQL);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE carreras DROP COLUMN facultad, DROP COLUMN referente, DROP COLUMN correo, DROP COLUMN modalidad, DROP COLUMN semestres, DROP COLUMN descripcion, DROP COLUMN en_revision, DROP COLUMN visible_fesol, DROP COLUMN wiki_habilitada, DROP COLUMN wiki_category_id, DROP COLUMN plan_path');
    }
};
