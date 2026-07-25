<?php

namespace App\Filament\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class SystemHealthWidget extends Widget
{
    protected static string $view = 'filament.widgets.system-health-widget';
    
    protected static ?int $sort = 5;
    
    protected int | string | array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = Auth::user();
        return $user && !$user->isItAdmin();
    }
}
