<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Ticket;
use App\Models\User;
use App\Models\TicketRating;
use App\Models\TicketSla;
use App\Enums\TicketCategory;
use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TicketDashboardSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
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

        $startDate = Carbon::create(2026, 1, 1, 8, 0, 0);
        $endDate = Carbon::now();
        $totalDays = $startDate->diffInDays($endDate);

        $this->command->info("Seeding tickets from {$startDate->toDateString()} to {$endDate->toDateString()}...");

        $totalTicketsToCreate = 300; // Let's create a healthy amount of tickets for the dashboard

        // Temporary disable observer to manually set SLA values without interference
        $dispatcher = Ticket::getEventDispatcher();
        Ticket::unsetEventDispatcher();

        DB::beginTransaction();

        try {
            for ($i = 0; $i < $totalTicketsToCreate; $i++) {
                $creator = $regularUsers->random();
                $agent = $adminUsers->random();
                
                // Random date between start date and today
                $randomDays = rand(0, $totalDays);
                $createdAt = clone $startDate;
                $createdAt->addDays($randomDays)->addHours(rand(0, 10))->addMinutes(rand(0, 59));

                $priority = collect(TicketPriority::cases())->random();
                
                // Only pick categories that exist in DB ENUM
                $allowedCategories = [
                    TicketCategory::IncidentManagement,
                    TicketCategory::ServiceRequest,
                    TicketCategory::UserSupport,
                    TicketCategory::AccessManagement,
                    TicketCategory::AssetManagement,
                    TicketCategory::ChangeManagement,
                    TicketCategory::NetworkSupport,
                    TicketCategory::SecuritySupport,
                    TicketCategory::DocumentationKb,
                ];
                $category = collect($allowedCategories)->random();
                
                // Determine SLA hours based on priority
                $slaHours = 24; // default
                if ($priority === TicketPriority::Critical) $slaHours = 2;
                elseif ($priority === TicketPriority::High) $slaHours = 4;
                elseif ($priority === TicketPriority::Medium) $slaHours = 8;
                elseif ($priority === TicketPriority::Low) $slaHours = 24;

                $dueAt = (clone $createdAt)->addHours($slaHours);

                // Simulate if ticket was resolved on time or breached (85% on time)
                $isOnTime = rand(1, 100) <= 85;
                
                if ($isOnTime) {
                    // Resolved before due date
                    $resolvedHours = rand(1, max(1, $slaHours - 1));
                    $resolvedAt = (clone $createdAt)->addHours($resolvedHours)->addMinutes(rand(0, 59));
                } else {
                    // Resolved after due date (Breached)
                    $resolvedHours = $slaHours + rand(1, 48);
                    $resolvedAt = (clone $createdAt)->addHours($resolvedHours)->addMinutes(rand(0, 59));
                }

                $closedAt = (clone $resolvedAt)->addDays(rand(1, 3));

                // Create Ticket
                $ticket = Ticket::create([
                    'ticket_number' => 'TKT-' . $createdAt->format('Ymd') . '-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT),
                    'user_id' => $creator->id,
                    'assigned_to' => $agent->id,
                    'category' => $category->value,
                    'priority' => $priority->value,
                    'status' => collect([TicketStatus::Resolved->value, TicketStatus::Closed->value])->random(),
                    'subject' => 'Issue seed data ' . ($i + 1),
                    'description' => 'Ini adalah data seeder untuk keperluan pengujian Executive Dashboard.',
                    'created_at' => $createdAt,
                    'updated_at' => $closedAt,
                    'resolved_at' => $resolvedAt,
                    'closed_at' => $closedAt,
                ]);

                // Create SLA record
                TicketSla::create([
                    'ticket_id' => $ticket->id,
                    'sla_due_at' => $dueAt,
                    'first_responded_at' => (clone $createdAt)->addMinutes(rand(10, 60)),
                    'sla_breach_sent_at' => !$isOnTime ? $dueAt->addMinutes(1) : null,
                    'created_at' => $createdAt,
                    'updated_at' => $resolvedAt,
                ]);

                // Create Rating (70% chance of rating)
                if (rand(1, 100) <= 70) {
                    $score = rand(3, 5); // mostly positive
                    if (!$isOnTime && rand(1, 100) <= 50) {
                        $score = rand(1, 3); // if breached, might get lower score
                    }
                    
                    TicketRating::create([
                        'ticket_id' => $ticket->id,
                        'user_id' => $creator->id,
                        'score' => $score,
                        'feedback' => 'Seeder feedback',
                        'created_at' => $closedAt,
                        'updated_at' => $closedAt,
                    ]);
                }
            }

            DB::commit();
            $this->command->info("$totalTicketsToCreate tickets seeded successfully.");

        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error('Error during seeding: ' . $e->getMessage());
        }

        // Restore dispatcher
        Ticket::setEventDispatcher($dispatcher);
    }
}
