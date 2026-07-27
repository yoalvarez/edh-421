<?php

namespace App\Enums;

enum TicketCategory: string
{
    case Hardware = 'hardware';
    case Software = 'software';
    case Network = 'network';
    case AccountAccess = 'account_access';
    case GeneralSupport = 'general_support';

    public function label(): string
    {
        return match ($this) {
            self::Hardware => 'Hardware',
            self::Software => 'Software & Sistem',
            self::Network => 'Jaringan & Infrastruktur',
            self::AccountAccess => 'Akun & Hak Akses',
            self::GeneralSupport => 'Bantuan Umum (Lainnya)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Hardware => 'danger',
            self::Software => 'info',
            self::Network => 'warning',
            self::AccountAccess => 'primary',
            self::GeneralSupport => 'gray',
        };
    }

    public static function serviceOptions(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $category) => [$category->value => $category->label()])
            ->all();
    }

    public static function tryLabel(?string $value): ?string
    {
        return self::tryFrom((string) $value)?->label() ?? $value;
    }

    public static function tryColor(?string $value): string
    {
        return self::tryFrom((string) $value)?->color() ?? 'gray';
    }
}
