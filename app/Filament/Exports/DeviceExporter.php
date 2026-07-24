<?php

namespace App\Filament\Exports;

use App\Models\Device;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class DeviceExporter extends Exporter
{
    protected static ?string $model = Device::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')
                ->label('ID'),
            ExportColumn::make('user.name')
                ->label('User'),
            ExportColumn::make('type')
                ->label('Tipe'),
            ExportColumn::make('hostname'),
            ExportColumn::make('ip_address')
                ->label('Alamat IP'),

            ExportColumn::make('brand')
                ->label('Merek'),
            ExportColumn::make('serial_number')
                ->label('Nomor Seri'),
            ExportColumn::make('os')
                ->label('Sistem Operasi'),

            ExportColumn::make('processor')
                ->label('Prosesor'),
            ExportColumn::make('ram')
                ->label('RAM'),
            ExportColumn::make('storage_type')
                ->label('Tipe Penyimpanan'),

            ExportColumn::make('condition')
                ->label('Kondisi'),
            ExportColumn::make('status')
                ->label('Status'),

            ExportColumn::make('notes')
                ->label('Catatan'),
            ExportColumn::make('created_at')
                ->label('Dibuat Pada'),
            ExportColumn::make('updated_at')
                ->label('Diperbarui Pada'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Ekspor perangkat telah selesai dan '.number_format($export->successful_rows).' baris berhasil diekspor.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' baris gagal diekspor.';
        }

        return $body;
    }
}
