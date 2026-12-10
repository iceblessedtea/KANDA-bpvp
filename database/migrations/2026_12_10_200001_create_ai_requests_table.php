<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20)->default('pending')->index(); // pending|processing|done|failed
            $table->text('input_text')->nullable();
            $table->json('files')->nullable();
            $table->foreignId('agenda_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });

        Schema::table('agendas', function (Blueprint $table): void {
            $table->boolean('is_ai_draft')->default(false)->after('reminded_at');
        });
    }

    public function down(): void
    {
        Schema::table('agendas', function (Blueprint $table): void {
            $table->dropColumn('is_ai_draft');
        });

        Schema::dropIfExists('ai_requests');
    }
};
