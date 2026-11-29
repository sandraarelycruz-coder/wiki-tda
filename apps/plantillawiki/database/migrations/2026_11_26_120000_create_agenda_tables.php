<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE event_activities (
    id bigserial PRIMARY KEY,
    event_id bigint NOT NULL REFERENCES events(id),
    carrera_id bigint REFERENCES carreras(id),
    title varchar(150) NOT NULL, kind varchar(60) NOT NULL,
    activity_date date NOT NULL, starts time NOT NULL, ends time NOT NULL CHECK (ends > starts),
    modality varchar(25) NOT NULL, venue varchar(250), description text, speaker varchar(150) NOT NULL,
    capacity integer NOT NULL CHECK (capacity > 0), preregistration boolean NOT NULL,
    certificate boolean NOT NULL, status varchar(25) NOT NULL, material varchar(255)
);
CREATE INDEX event_activities_schedule ON event_activities(event_id, activity_date, starts);
CREATE TABLE activity_registrations (
    activity_id bigint NOT NULL REFERENCES event_activities(id),
    user_id bigint NOT NULL REFERENCES users(id),
    PRIMARY KEY (activity_id, user_id)
);
SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TABLE activity_registrations');
        DB::statement('DROP TABLE event_activities');
    }
};
