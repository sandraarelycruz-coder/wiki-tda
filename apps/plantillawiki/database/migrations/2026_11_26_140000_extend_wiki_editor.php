<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE wiki_articles
    ADD COLUMN summary text,
    ADD COLUMN carrera_id bigint REFERENCES carreras(id) ON DELETE SET NULL,
    ADD COLUMN event_id bigint REFERENCES events(id) ON DELETE SET NULL,
    ADD COLUMN in_review boolean NOT NULL DEFAULT false,
    ADD COLUMN reads bigint NOT NULL DEFAULT 0;
CREATE TABLE wiki_attachments (
    id bigserial PRIMARY KEY, article_id bigint NOT NULL REFERENCES wiki_articles(id) ON DELETE CASCADE,
    name varchar(255) NOT NULL, path varchar(255) NOT NULL, bytes bigint NOT NULL
);
CREATE INDEX wiki_attachments_article ON wiki_attachments(article_id);
SQL);
    }
    public function down(): void
    {
        DB::unprepared('DROP TABLE wiki_attachments; ALTER TABLE wiki_articles DROP COLUMN summary, DROP COLUMN carrera_id, DROP COLUMN event_id, DROP COLUMN in_review, DROP COLUMN reads');
    }
};
