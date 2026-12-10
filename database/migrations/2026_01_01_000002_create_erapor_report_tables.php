<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('report_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained()->cascadeOnDelete();
            $table->foreignId('semester_id')->constrained()->cascadeOnDelete();
            $table->foreignId('homeroom_teacher_id')->nullable()->constrained('teachers')->nullOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('report_templates')->nullOnDelete();
            $table->enum('status', ['belum', 'proses', 'lengkap', 'disahkan'])->default('belum');
            $table->decimal('average', 5, 2)->nullable();
            $table->unsignedSmallInteger('rank')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'semester_id']);
        });

        Schema::create('attitudes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_card_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['spiritual', 'sosial']);
            $table->string('predikat')->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
            $table->unique(['report_card_id', 'type']);
        });

        Schema::create('knowledge_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 5, 2)->nullable();
            $table->string('predikat', 5)->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
            $table->unique(['report_card_id', 'subject_id']);
        });

        Schema::create('skills_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_card_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 5, 2)->nullable();
            $table->string('predikat', 5)->nullable();
            $table->text('deskripsi')->nullable();
            $table->timestamps();
            $table->unique(['report_card_id', 'subject_id']);
        });

        Schema::create('extracurriculars', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_card_id')->constrained()->cascadeOnDelete();
            $table->string('name')->nullable();
            $table->string('predikat')->nullable();
            $table->string('keterangan')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_card_id')->constrained()->cascadeOnDelete();
            $table->string('jenis')->nullable();
            $table->string('keterangan')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_card_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('sakit')->default(0);
            $table->unsignedSmallInteger('izin')->default(0);
            $table->unsignedSmallInteger('alpha')->default(0);
            $table->timestamps();
        });

        Schema::create('homeroom_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_card_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('parent_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_card_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('response')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_responses');
        Schema::dropIfExists('homeroom_notes');
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('achievements');
        Schema::dropIfExists('extracurriculars');
        Schema::dropIfExists('skills_scores');
        Schema::dropIfExists('knowledge_scores');
        Schema::dropIfExists('attitudes');
        Schema::dropIfExists('report_cards');
    }
};
