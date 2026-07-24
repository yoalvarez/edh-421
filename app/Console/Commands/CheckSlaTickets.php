<?php

namespace App\Console\Commands;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketSlaBreachNotification;
use App\Notifications\TicketSlaWarningNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class CheckSlaTickets extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'tickets:check-sla
                            {--warning-hours=6 : Hours before SLA deadline to send warning}
                            {--dry-run : Preview tickets without sending notifications}';

    /**
     * The console command description.
     */
    protected $description = 'Check SLA status of open tickets and send warning/breach notifications';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $warningHours = (int) $this->option('warning-hours');
        $isDryRun = (bool) $this->option('dry-run');

        if ($isDryRun) {
            $this->warn('[DRY RUN] No notifications will be sent.');
        }

        $warningCount = $this->processWarnings($warningHours, $isDryRun);
        $breachCount = $this->processBreaches($isDryRun);

        $this->info("SLA check complete — Warning: {$warningCount}, Breach: {$breachCount}");

        return self::SUCCESS;
    }

    /**
     * Process tickets approaching SLA deadline (within warning window).
     */
    private function processWarnings(int $warningHours, bool $isDryRun): int
    {
        $tickets = Ticket::whereIn('status', TicketStatus::openValues())
            ->whereHas('sla', fn ($q) => $q
                ->whereNotNull('sla_due_at')
                ->where('sla_due_at', '>', now())                           // belum breach
                ->where('sla_due_at', '<=', now()->addHours($warningHours)) // dalam window warning
                ->whereNull('sla_warning_sent_at')                          // belum pernah notif
            )
            ->with(['assignedTo', 'sla'])
            ->get();

        if ($tickets->isEmpty()) {
            $this->line('No SLA warnings to send.');

            return 0;
        }

        $count = 0;

        foreach ($tickets as $ticket) {
            $recipients = $this->resolveRecipients($ticket);

            if ($recipients->isEmpty()) {
                $this->warn("  [Warning] Ticket {$ticket->ticket_number}: no recipients found, skipping.");

                continue;
            }

            if (! $isDryRun) {
                Notification::send($recipients, TicketSlaWarningNotification::fromTicket($ticket));
                $ticket->sla->update(['sla_warning_sent_at' => now()]);
            }

            $this->line("  [Warning] {$ticket->ticket_number} — SLA: {$ticket->sla->sla_due_at->format('d/m/Y H:i')} — Notified {$recipients->count()} recipient(s)");
            $count++;
        }

        return $count;
    }

    /**
     * Process tickets that have already breached their SLA.
     */
    private function processBreaches(bool $isDryRun): int
    {
        $tickets = Ticket::whereIn('status', TicketStatus::openValues())
            ->whereHas('sla', fn ($q) => $q
                ->whereNotNull('sla_due_at')
                ->where('sla_due_at', '<', now())   // sudah breach
                ->whereNull('sla_breach_sent_at')   // belum pernah notif breach
            )
            ->with(['assignedTo', 'sla'])
            ->get();

        if ($tickets->isEmpty()) {
            $this->line('No SLA breaches to notify.');

            return 0;
        }

        // Untuk breach, selalu notifikasi semua admin (bukan hanya assignee)
        $allAdmins = User::itAdmins()->get();

        $count = 0;

        foreach ($tickets as $ticket) {
            // Kirim ke assignee + semua admin (Notification::send dedup per user otomatis tidak ada,
            // jadi kita buat unique collection berdasarkan id)
            $recipients = $allAdmins;

            if ($assignee = $ticket->assignedTo) {
                $recipients = $allAdmins->merge(collect([$assignee]))->unique('id');
            }

            if (! $isDryRun) {
                Notification::send($recipients, TicketSlaBreachNotification::fromTicket($ticket));
                $ticket->sla->update(['sla_breach_sent_at' => now()]);
            }

            $this->line("  [Breach]  {$ticket->ticket_number} — SLA: {$ticket->sla->sla_due_at->format('d/m/Y H:i')} — Notified {$recipients->count()} recipient(s)");
            $count++;
        }

        return $count;
    }

    /**
     * Resolve notification recipients for a warning:
     * - Assignee if the ticket has one
     * - All IT Admins otherwise
     */
    private function resolveRecipients(Ticket $ticket)
    {
        if ($ticket->assignedTo) {
            return collect([$ticket->assignedTo]);
        }

        return User::itAdmins()->get();
    }
}
