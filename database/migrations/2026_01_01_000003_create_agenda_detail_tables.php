<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agenda_meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agenda_id')->unique()->constrained('agendas')->cascadeOnDelete();
            $table->string('chairperson', 150);
            $table->text('participants');
            $table->longText('discussion');
            $table->text('decisions')->nullable();
            $table->text('follow_ups')->nullable();
            $table->timestamps();
        });

        Schema::create('agenda_guest_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agenda_id')->unique()->constrained('agendas')->cascadeOnDelete();
            $table->string('company_name', 200)->index();
            $table->string('representative_name', 150);
            $table->string('representative_contact', 100);
            $table->string('representative_position', 100)->nullable();
            $table->text('purpose');
            $table->boolean('has_job_vacancy')->default(false);
            $table->timestamps();
        });

        Schema::create('job_vacancies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agenda_id')->constrained('agendas')->cascadeOnDelete();
            $table->string('position', 150);
            $table->unsignedInteger('quota');
            $table->text('qualifications');
            $table->string('work_location', 150)->nullable();
            $table->date('deadline')->nullable();
            $table->timestamps();
        });

        Schema::create('agenda_other_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agenda_id')->unique()->constrained('agendas')->cascadeOnDelete();
            $table->longText('description');
            $table->text('result')->nullable();
            $table->timestamps();
        });

        Schema::create('agenda_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agenda_id')->constrained('agendas')->cascadeOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->string('path', 255);
            $table->string('thumbnail_path', 255);
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 50);
            $table->unsignedInteger('size_bytes');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->text('watermark_text');
            $table->dateTime('uploaded_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agenda_photos');
        Schema::dropIfExists('agenda_other_activities');
        Schema::dropIfExists('job_vacancies');
        Schema::dropIfExists('agenda_guest_visits');
        Schema::dropIfExists('agenda_meetings');
    }
};
