<?php

namespace App\Filament\Pages;

use Filament\Forms\Form;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Support\Facades\Auth;

class ExecutiveDashboard extends BaseDashboard
{
    protected static ?string $navigationIcon = 'heroicon-o-presentation-chart-line';
    protected static ?string $navigationGroup = 'Executive Dashboard';
    protected static ?string $title = 'Executive Dashboard';
    protected static ?string $navigationLabel = 'Laporan & Analitik';
    protected static string $routePath = 'executive-dashboard';
    
    public static function canAccess(): bool
    {
        $user = Auth::user();
        return $user && $user->isItAdmin();
    }

    public function getColumns(): int | string | array
    {
        return 2;
    }

    public function getWidgets(): array
    {
        return [
            \App\Filament\Widgets\ExecutiveInsightsWidget::class,
            \App\Filament\Widgets\ExecutiveKpiWidget::class,
            \App\Filament\Widgets\TicketTrendChartWidget::class,
            \App\Filament\Widgets\TicketsByCategoryChartWidget::class,
            \App\Filament\Widgets\AverageResolutionTimeChartWidget::class,
            \App\Filament\Widgets\SlaComplianceChartWidget::class,
            \App\Filament\Widgets\CsatTrendChartWidget::class,
            \App\Filament\Widgets\AgentLeaderboardWidget::class,
        ];
    }
}
