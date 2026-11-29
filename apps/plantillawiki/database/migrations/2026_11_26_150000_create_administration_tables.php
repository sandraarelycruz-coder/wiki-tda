<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
    public function up(): void {
        DB::unprepared(<<<'SQL'
ALTER TABLE users ADD COLUMN last_login_at timestamp;
CREATE TABLE collaborator_invitations (
 id bigserial PRIMARY KEY, name varchar(150) NOT NULL, email varchar(150) NOT NULL UNIQUE,
 role varchar(20) NOT NULL, carrera_id bigint REFERENCES carreras(id) ON DELETE SET NULL,
 abilities jsonb NOT NULL, welcome text, copy_sender boolean NOT NULL, sender_id bigint REFERENCES users(id) ON DELETE SET NULL,
 token_hash varchar(64) NOT NULL UNIQUE, expires_at timestamptz NOT NULL, accepted_at timestamptz
);
CREATE TABLE fesol_settings (id smallint PRIMARY KEY, registration boolean NOT NULL, review boolean NOT NULL, attachments boolean NOT NULL);
INSERT INTO fesol_settings VALUES (1,true,true,true);
CREATE TABLE administration_log (id bigserial PRIMARY KEY, actor varchar(150), action text NOT NULL, created_at timestamptz NOT NULL DEFAULT now());
CREATE TABLE editorial_backups (id bigserial PRIMARY KEY, path varchar(255) NOT NULL, bytes bigint NOT NULL, created_at timestamptz NOT NULL DEFAULT now());
SQL);
    }
    public function down(): void {
        DB::unprepared('DROP TABLE editorial_backups, administration_log, fesol_settings, collaborator_invitations; ALTER TABLE users DROP COLUMN last_login_at');
    }
};
