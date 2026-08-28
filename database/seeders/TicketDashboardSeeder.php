<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Ticket;
use App\Models\User;
use App\Models\TicketRating;
use App\Models\TicketSla;
use App\Models\TicketResponse;
use App\Models\TicketAuditLog;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TicketDashboardSeeder extends Seeder
{
    public function run(): void
    {
        $adminUsers = User::itAdmins()->get();
        if ($adminUsers->isEmpty()) {
            $this->command->warn('No IT Admin users found. Seeder aborted.');
            return;
        }

        $regularUsers = User::whereNotIn('id', $adminUsers->pluck('id'))->get();
        if ($regularUsers->isEmpty()) {
            $this->command->warn('No regular users found. Seeder aborted.');
            return;
        }

        $this->command->info("Membersihkan seluruh data relasi tiket...");
        
        // Bersihkan data lama dengan TRUNCATE untuk mereset ID ke 1
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        TicketRating::truncate();
        TicketSla::truncate();
        TicketResponse::truncate();
        TicketAuditLog::truncate();
        Ticket::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        $startDate = Carbon::create(2025, 6, 1, 8, 0, 0); 
        $endDate = Carbon::now();
        $totalDays = $startDate->diffInDays($endDate);

        $this->command->info("Seeding tickets with FULL LIFECYCLE (Logs, Responses, SLAs)...");

        $totalTicketsToCreate = 500;

        $dispatcher = Ticket::getEventDispatcher();
        Ticket::unsetEventDispatcher();

        DB::beginTransaction();

        try {
            for ($i = 0; $i < $totalTicketsToCreate; $i++) {
                $creator = $regularUsers->random();
                $agent = $adminUsers->random();
                
                $randomDays = rand(0, $totalDays);
                $createdAt = (clone $startDate)->addDays($randomDays)->addHours(rand(0, 10))->addMinutes(rand(0, 59));

                $priority = collect(TicketPriority::cases())->random();
                $category = collect(TicketCategory::cases())->random();
                
                $slaHours = match($priority) {
                    TicketPriority::Critical => 2,
                    TicketPriority::High => 4,
                    TicketPriority::Medium => 8,
                    TicketPriority::Low => 24,
                };

                $dueAt = (clone $createdAt)->addHours($slaHours);
                $daysSinceCreated = $createdAt->diffInDays($endDate);
                
                // Distribusi status logis
                if ($daysSinceCreated > 14) {
                    $status = collect([TicketStatus::Resolved->value, TicketStatus::Closed->value])->random();
                } else {
                    $rand = rand(1, 100);
                    if ($rand <= 15) $status = TicketStatus::Open->value;
                    elseif ($rand <= 35) $status = TicketStatus::InProgress->value;
                    elseif ($rand <= 50) $status = TicketStatus::WaitingForUser->value;
                    elseif ($rand <= 70) $status = TicketStatus::Resolved->value;
                    else $status = TicketStatus::Closed->value;
                }

                $isFinished = in_array($status, [TicketStatus::Resolved->value, TicketStatus::Closed->value]);
                $isOnTime = rand(1, 100) <= 85;
                
                $resolvedAt = null;
                $closedAt = null;

                if ($isFinished) {
                    if ($isOnTime) {
                        $resolvedHours = rand(1, max(1, $slaHours - 1));
                    } else {
                        $resolvedHours = $slaHours + rand(1, 48); // Telat
                    }
                    $resolvedAt = (clone $createdAt)->addHours($resolvedHours)->addMinutes(rand(0, 59));
                    
                    if ($status === TicketStatus::Closed->value) {
                        $closedAt = (clone $resolvedAt)->addDays(rand(1, 3));
                    }
                }

                // 1. Buat Tiket Inti
                $ticket = Ticket::create([
                    'ticket_number' => 'TKT-' . $createdAt->format('Ymd') . '-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                    'user_id' => $creator->id,
                    'category' => $category->value,
                    'priority' => $priority->value,
                    'status' => $status,
                    'subject' => 'Kendala pada ' . $category->label() . ' #' . ($i + 1),
                    'description' => 'Ini adalah keluhan awal yang diinput oleh user terkait masalah ' . $category->label() . '.',
                    'created_at' => $createdAt,
                    'updated_at' => $closedAt ?? ($resolvedAt ?? (clone $createdAt)->addHours(rand(1,5))),
                    'resolved_at' => $resolvedAt,
                    'closed_at' => $closedAt,
                ]);

                // 2. Audit Log: Created
                TicketAuditLog::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $creator->id,
                    'event' => 'created',
                    'description' => 'Tiket baru berhasil dibuat.',
                    'new_values' => ['status' => TicketStatus::Open->value, 'priority' => $priority->value],
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                // Waktu respon admin (Agent mengambil tiket)
                $firstRespondedAt = (clone $createdAt)->addMinutes(rand(5, 60));
                
                // 3. Assign Agent jika status BUKAN Open, ATAU secara acak jika Open
                if ($status !== TicketStatus::Open->value || rand(1, 100) > 50) {
                    $ticket->update(['assigned_to' => $agent->id]);
                    
                    TicketAuditLog::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $agent->id,
                        'event' => 'assigned',
                        'description' => 'Tiket ditugaskan kepada agen.',
                        'new_values' => ['assigned_to' => $agent->id],
                        'created_at' => $firstRespondedAt,
                        'updated_at' => $firstRespondedAt,
                    ]);

                    // Admin balas (Response pertama)
                    TicketResponse::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $agent->id,
                        'message' => 'Halo, tiket ini sudah saya terima dan sedang dalam pengecekan.',
                        'is_internal_note' => false,
                        'created_at' => $firstRespondedAt,
                        'updated_at' => $firstRespondedAt,
                    ]);
                } else {
                    $firstRespondedAt = null; // Belum ditugaskan
                }

                // 4. Proses Log & Response berdasarkan Status Akhir
                $lastActionTime = $firstRespondedAt ?? $createdAt;
                
                if (in_array($status, [TicketStatus::InProgress->value, TicketStatus::WaitingForUser->value, TicketStatus::Resolved->value, TicketStatus::Closed->value])) {
                    $inProgressTime = (clone $lastActionTime)->addMinutes(rand(10, 45));
                    
                    TicketAuditLog::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $agent->id,
                        'event' => 'status_changed',
                        'description' => 'Status tiket diubah menjadi In Progress.',
                        'old_values' => ['status' => TicketStatus::Open->value],
                        'new_values' => ['status' => TicketStatus::InProgress->value],
                        'created_at' => $inProgressTime,
                        'updated_at' => $inProgressTime,
                    ]);
                    $lastActionTime = $inProgressTime;
                }

                if ($status === TicketStatus::WaitingForUser->value) {
                    $waitTime = (clone $lastActionTime)->addMinutes(rand(10, 60));
                    TicketResponse::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $agent->id,
                        'message' => 'Mohon informasi tambahan terkait error yang muncul di layar, apakah ada screenshotnya?',
                        'created_at' => $waitTime,
                        'updated_at' => $waitTime,
                    ]);
                    TicketAuditLog::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $agent->id,
                        'event' => 'status_changed',
                        'description' => 'Status tiket diubah menjadi Menunggu User.',
                        'old_values' => ['status' => TicketStatus::InProgress->value],
                        'new_values' => ['status' => TicketStatus::WaitingForUser->value],
                        'created_at' => $waitTime,
                        'updated_at' => $waitTime,
                    ]);
                }

                if ($isFinished) {
                    // Beri balasan penutup
                    $resolveMsgTime = (clone $resolvedAt)->subMinutes(5);
                    TicketResponse::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $agent->id,
                        'message' => 'Kendala sudah diperbaiki. Sistem sudah berjalan normal kembali. Saya akan menutup tiket ini.',
                        'created_at' => $resolveMsgTime,
                        'updated_at' => $resolveMsgTime,
                    ]);

                    TicketAuditLog::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $agent->id,
                        'event' => 'status_changed',
                        'description' => 'Tiket telah diselesaikan.',
                        'new_values' => ['status' => TicketStatus::Resolved->value],
                        'created_at' => $resolvedAt,
                        'updated_at' => $resolvedAt,
                    ]);

                    if ($status === TicketStatus::Closed->value) {
                        TicketAuditLog::create([
                            'ticket_id' => $ticket->id,
                            'user_id' => $creator->id, // User auto close / sistem
                            'event' => 'status_changed',
                            'description' => 'Tiket ditutup.',
                            'new_values' => ['status' => TicketStatus::Closed->value],
                            'created_at' => $closedAt,
                            'updated_at' => $closedAt,
                        ]);

                        if (rand(1, 100) <= 75) {
                            $score = rand(3, 5); 
                            if (!$isOnTime && rand(1, 100) <= 50) $score = rand(1, 3);
                            
                            TicketRating::create([
                                'ticket_id' => $ticket->id,
                                'user_id' => $creator->id,
                                'score' => $score,
                                'feedback' => 'Penanganan ' . ($score >= 4 ? 'sangat memuaskan dan cepat' : 'agak lambat tapi selesai') . '.',
                                'created_at' => clone $closedAt,
                                'updated_at' => clone $closedAt,
                            ]);
                        }
                    }
                }

                // 5. Buat SLA Record
                TicketSla::create([
                    'ticket_id' => $ticket->id,
                    'sla_due_at' => $dueAt,
                    'first_responded_at' => $firstRespondedAt,
                    'sla_breach_sent_at' => ($isFinished && !$isOnTime) ? $dueAt->addMinutes(1) : null,
                    'created_at' => $createdAt,
                    'updated_at' => $resolvedAt ?? $createdAt,
                ]);
            }

            DB::commit();
            $this->command->info("$totalTicketsToCreate FULL LIFECYCLE tickets seeded successfully.");

        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error('Error during seeding: ' . $e->getMessage());
        }

        Ticket::setEventDispatcher($dispatcher);
    }
}
