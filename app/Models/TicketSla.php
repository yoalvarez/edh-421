<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketSla extends Model
{
    protected $table = 'ticket_sla';

    protected $fillable = [
        'ticket_id',
        'sla_due_at',
        'sla_paused_at',
        'sla_warning_sent_at',
        'sla_breach_sent_at',
        'first_responded_at',
    ];

    protected $casts = [
        'sla_due_at'          => 'datetime',
        'sla_paused_at'       => 'datetime',
        'sla_warning_sent_at' => 'datetime',
        'sla_breach_sent_at'  => 'datetime',
        'first_responded_at'  => 'datetime',
    ];

    // -------------------------------------------------------------------------
    // Relationships
    // -------------------------------------------------------------------------

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * Cek apakah SLA sudah melewati batas waktu (breach).
     */
    public function isOverdue(): bool
    {
        return $this->sla_due_at !== null && $this->sla_due_at->isPast();
    }

    /**
     * Hitung berapa menit SLA sudah di-pause.
     */
    public function pausedMinutes(): int
    {
        if (! $this->sla_paused_at) {
            return 0;
        }

        return (int) $this->sla_paused_at->diffInMinutes(now());
    }
}
