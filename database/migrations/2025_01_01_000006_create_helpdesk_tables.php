<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel helpdesk (final state):
 * - tickets          : tiket aduan (core data, tanpa kolom SLA)
 * - ticket_sla       : data SLA per tiket (1:1, dipisah untuk clean separation)
 * - ticket_responses : balasan/respons tiket
 * - ticket_attachments : lampiran tiket (file_data kolom untuk backward-compat, nullable)
 * - ticket_audit_logs : log perubahan tiket
 * - ticket_ratings   : penilaian kepuasan setelah tiket resolved
 */
return new class extends Migration
{
    public function up(): void
    {
        // Tabel utama tiket
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();        // Pelapor
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete(); // Perangkat terkait
            $table->boolean('is_external_device')->default(false);
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); // IT Admin handler

            $table->enum('category', [
                'incident_management',
                'service_request',
                'user_support',
                'access_management',
                'asset_management',
                'change_management',
                'network_support',
                'security_support',
                'documentation_kb',
            ])->default('incident_management');

            $table->enum('priority', ['low', 'medium', 'high', 'critical'])->default('medium');
            $table->string('subject');
            $table->text('description');

            $table->enum('status', [
                'open',
                'in_progress',
                'waiting_for_user',
                'pending_vendor',
                'resolved',
                'closed',
            ])->default('open');

            $table->text('resolution_notes')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            // Performance indexes
            $table->index('assigned_to');
            $table->index('status');
            $table->index('priority');
            $table->index('category');
            $table->index('created_at');
            $table->index(['status', 'user_id'], 'tickets_status_user_id_index');
        });

        // Data SLA per tiket (dipisah untuk clean separation of concerns)
        Schema::create('ticket_sla', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            $table->timestamp('sla_due_at')->nullable();           // Tenggat waktu SLA
            $table->timestamp('sla_paused_at')->nullable();        // Waktu SLA di-pause
            $table->timestamp('sla_warning_sent_at')->nullable();  // Notifikasi warning terkirim
            $table->timestamp('sla_breach_sent_at')->nullable();   // Notifikasi breach terkirim
            $table->timestamp('first_responded_at')->nullable();   // Waktu respons pertama admin

            $table->timestamps();

            $table->index(['sla_due_at', 'sla_warning_sent_at'], 'idx_sla_warning');
            $table->index(['sla_due_at', 'sla_breach_sent_at'], 'idx_sla_breach');
        });

        // Balasan/percakapan tiket
        Schema::create('ticket_responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('message');
            $table->boolean('is_internal_note')->default(false);
            $table->timestamps();
        });

        // Lampiran tiket
        Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('file_path')->nullable();       // Path file di storage
            $table->longText('file_data')->nullable();     // Binary data (legacy, nullable)
            $table->string('file_name');
            $table->string('file_type')->nullable();
            $table->unsignedBigInteger('file_size')->nullable();
            $table->timestamps();
        });

        // Log audit perubahan tiket
        Schema::create('ticket_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('event');          // created, status_changed, assigned, resolved, closed, updated
            $table->string('description');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamps();
        });

        // Penilaian kepuasan user setelah tiket resolved
        Schema::create('ticket_ratings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('score'); // 1-5
            $table->text('feedback')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index('score');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_ratings');
        Schema::dropIfExists('ticket_audit_logs');
        Schema::dropIfExists('ticket_attachments');
        Schema::dropIfExists('ticket_responses');
        Schema::dropIfExists('ticket_sla');
        Schema::dropIfExists('tickets');
    }
};
