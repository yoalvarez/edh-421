<?php

namespace App\Models;

use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Observers\TicketObserver;
use App\Settings\SlaSettings;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

#[ObservedBy([TicketObserver::class])]
class Ticket extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'resolved_at' => 'datetime',
        'closed_at'   => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket) {
            if (empty($ticket->ticket_number)) {
                $ticket->ticket_number = self::generateTicketNumber();
            }
        });

        // Setelah tiket tersimpan, buat record ticket_sla dengan kalkulasi awal
        static::created(function (Ticket $ticket) {
            $sla = app(SlaSettings::class);
            $dueAt = now()->addHours(
                TicketPriority::tryFrom($ticket->priority)?->slaHours($sla) ?? $sla->low_hours
            );

            $ticket->sla()->create([
                'sla_due_at' => $dueAt,
            ]);
        });
    }

    public static function generateTicketNumber(): string
    {
        return DB::transaction(function () {
            $prefix = 'TKT';
            $date = now()->format('Ymd');

            // Use lockForUpdate to prevent race conditions
            $lastTicket = self::whereDate('created_at', today())
                ->lockForUpdate()
                ->orderBy('id', 'desc')
                ->first();

            $sequence = $lastTicket ? (int) substr($lastTicket->ticket_number, -4) + 1 : 1;

            return sprintf('%s-%s-%04d', $prefix, $date, $sequence);
        });
    }

    // Relationships
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to')->withTrashed();
    }

    public function responses(): HasMany
    {
        return $this->hasMany(TicketResponse::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(TicketAuditLog::class)->orderByDesc('created_at');
    }

    public function rating(): HasOne
    {
        return $this->hasOne(TicketRating::class);
    }

    /**
     * Relasi 1:1 ke tabel ticket_sla.
     * Gunakan $ticket->sla->sla_due_at, dst.
     */
    public function sla(): HasOne
    {
        return $this->hasOne(TicketSla::class);
    }

    // Accessors
    public function getPriorityColorAttribute(): string
    {
        return TicketPriority::tryColor($this->priority);
    }

    public function getStatusColorAttribute(): string
    {
        return TicketStatus::tryColor($this->status);
    }

    public function getCategoryLabelAttribute(): string
    {
        return TicketCategory::tryLabel($this->category);
    }

    public function getPriorityLabelAttribute(): string
    {
        return TicketPriority::tryLabel($this->priority);
    }

    public function getStatusLabelAttribute(): string
    {
        return TicketStatus::tryLabel($this->status);
    }

    public function isSlaOverdue(): bool
    {
        $sla = $this->sla;

        return $sla?->sla_due_at !== null
            && $sla->sla_due_at->isPast()
            && $this->isOpen();
    }

    // Helper methods
    public function isOpen(): bool
    {
        return in_array($this->status, TicketStatus::openValues(), true);
    }

    public function isCompleted(): bool
    {
        return in_array($this->status, TicketStatus::completedValues(), true);
    }

    public function isPausedStatus(): bool
    {
        return in_array($this->status, TicketStatus::pausedValues(), true);
    }

    public function canBeEdited(): bool
    {
        return $this->status !== TicketStatus::Closed->value;
    }

    public function markAsResolved(?string $notes = null): void
    {
        $this->update([
            'status' => TicketStatus::Resolved->value,
            'resolution_notes' => $notes,
            'resolved_at' => now(),
        ]);
    }

    public function close(): void
    {
        $this->update([
            'status' => TicketStatus::Closed->value,
            'closed_at' => now(),
        ]);
    }

    public function reopen(string $reason): void
    {
        $sla = app(SlaSettings::class);
        $newSlaDueAt = now()->addHours(
            TicketPriority::tryFrom($this->priority)?->slaHours($sla) ?? $sla->low_hours
        );

        // Hapus rating sebelumnya agar user bisa memberikan penilaian ulang
        $this->rating()->delete();

        $this->update([
            // Jika masih ada penanggung jawab, langsung masuk in_progress
            // Jika tidak ada, kembali ke open agar bisa di-assign ulang
            'status'           => $this->assigned_to ? TicketStatus::InProgress->value : TicketStatus::Open->value,
            'resolution_notes' => null, // Hapus keterangan penyelesaian lama
            'resolved_at'      => null,
            'closed_at'        => null,
        ]);

        // Reset semua kolom SLA di ticket_sla
        $this->sla()->updateOrCreate(
            ['ticket_id' => $this->id],
            [
                'sla_due_at'          => $newSlaDueAt,
                'sla_paused_at'       => null,
                'sla_warning_sent_at' => null,
                'sla_breach_sent_at'  => null,
            ]
        );

        // Tambahkan komentar internal bahwa tiket ini direopen
        $roleName = auth()->user()?->isItAdmin() ? 'Admin/Agent' : 'User';
        \App\Models\TicketResponse::create([
            'ticket_id'        => $this->id,
            'user_id'          => auth()->id(),
            'message'          => "Tiket dibuka kembali (Reopen) oleh {$roleName}. Alasan: {$reason}",
            'is_internal_note' => false,
        ]);
    }

    public function hasBeenRated(): bool
    {
        return $this->rating()->exists();
    }

    public function canBeRated(): bool
    {
        return $this->status === TicketStatus::Resolved->value
            && ! $this->hasBeenRated();
    }

    public function canBeClosedByReporter(User $user): bool
    {
        return (int) $this->user_id === (int) $user->getKey()
            && $this->status === TicketStatus::Resolved->value;
    }
}
