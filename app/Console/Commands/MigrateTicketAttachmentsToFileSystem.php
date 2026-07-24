<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class MigrateTicketAttachmentsToFileSystem extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tickets:migrate-attachments';

    /**
     * The console command description.
     */
    protected $description = 'Migrasi file lampiran tiket dari kolom base64 (DB) ke Local File System';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Memulai migrasi lampiran tiket...');

        $attachments = \App\Models\TicketAttachment::whereNotNull('file_data')->get();

        if ($attachments->isEmpty()) {
            $this->info('Tidak ada lampiran lama yang perlu dimigrasi.');
            return self::SUCCESS;
        }

        $bar = $this->output->createProgressBar(count($attachments));
        $bar->start();

        foreach ($attachments as $attachment) {
            try {
                // Decode base64
                $fileContent = base64_decode($attachment->file_data);
                if (empty($fileContent)) {
                    continue; // Skip jika corrupt atau kosong
                }

                // Generate unique filename untuk mencegah bentrok
                $extension = pathinfo($attachment->file_name, PATHINFO_EXTENSION);
                $uniqueName = uniqid() . '_' . time() . '.' . $extension;
                $filePath = 'ticket-attachments/' . $uniqueName;

                // Simpan ke storage public
                \Illuminate\Support\Facades\Storage::disk('public')->put($filePath, $fileContent);

                // Update database
                $attachment->update([
                    'file_path' => $filePath,
                    'file_data' => null, // Bebaskan memori DB!
                ]);

            } catch (\Exception $e) {
                $this->error("\nGagal memigrasi attachment ID: {$attachment->id}. Error: {$e->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Migrasi lampiran selesai!');

        return self::SUCCESS;
    }
}
