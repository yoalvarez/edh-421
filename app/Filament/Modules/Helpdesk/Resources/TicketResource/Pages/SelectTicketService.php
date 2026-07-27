<?php

namespace App\Filament\Modules\Helpdesk\Resources\TicketResource\Pages;

use App\Filament\Modules\Helpdesk\Resources\TicketResource;
use Filament\Resources\Pages\Page;

class SelectTicketService extends Page
{
    protected static string $resource = TicketResource::class;

    protected static string $view = 'filament.resources.ticket-resource.pages.select-ticket-service';

    protected static ?string $title = 'Rekam Tiket Baru';

    public function getSubheading(): ?string
    {
        return 'Pilih kategori permasalahan yang sesuai. Tim IT Helpdesk siap membantu.';
    }

    public function getServices(): array
    {
        return [
            [
                'key'         => 'hardware',
                'label'       => 'Hardware',
                'description' => 'Perangkat fisik bermasalah — laptop/PC tidak menyala, monitor rusak, printer error, keyboard atau mouse tidak berfungsi.',
                'icon'        => 'heroicon-o-cpu-chip',
                'color'       => 'danger',
            ],
            [
                'key'         => 'software',
                'label'       => 'Software & Sistem',
                'description' => 'Masalah atau permintaan terkait aplikasi — error program, permintaan instalasi, update software, atau konfigurasi sistem.',
                'icon'        => 'heroicon-o-code-bracket-square',
                'color'       => 'info',
            ],
            [
                'key'         => 'network',
                'label'       => 'Jaringan & Infrastruktur',
                'description' => 'Koneksi internet/WiFi putus atau lambat, masalah kabel LAN, konfigurasi jaringan, atau gangguan akses VPN.',
                'icon'        => 'heroicon-o-wifi',
                'color'       => 'warning',
            ],
            [
                'key'         => 'account_access',
                'label'       => 'Akun & Hak Akses',
                'description' => 'Lupa password, akun terkunci, permintaan akses ke sistem/folder, pembuatan akun baru, atau masalah keamanan data.',
                'icon'        => 'heroicon-o-key',
                'color'       => 'primary',
            ],
            [
                'key'         => 'general_support',
                'label'       => 'Bantuan Umum (Lainnya)',
                'description' => 'Pertanyaan teknis umum, permintaan panduan penggunaan, atau permasalahan IT yang tidak termasuk kategori di atas.',
                'icon'        => 'heroicon-o-chat-bubble-left-right',
                'color'       => 'success',
            ],
        ];
    }

    public function getCreateUrl(string $category): string
    {
        return TicketResource::getUrl('create', ['category' => $category]);
    }
}
