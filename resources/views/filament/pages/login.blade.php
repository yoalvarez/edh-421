<x-filament-panels::page.simple>
    <style>
        /* Desain senada dengan landing page (Corporate Theme) */
        body, html, .fi-simple-layout {
            background-color: #0f172a !important;
            background-image: radial-gradient(circle at 100% 0%, #1e293b 0%, #0f172a 50%, #0f172a 100%) !important;
        }
        .fi-simple-main {
            position: relative;
            z-index: 10;
        }
        /* Style card form */
        .fi-simple-main-ctn > main {
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.5), 0 10px 10px -5px rgba(0, 0, 0, 0.2) !important;
            border: 1px solid rgba(255, 255, 255, 0.1) !important;
            border-radius: 1rem !important;
        }
        
        .back-link {
            display: inline-flex;
            align-items: center;
            color: #94a3b8;
            font-size: 0.875rem;
            text-decoration: none;
            transition: color 0.2s;
            position: fixed;
            top: 1.5rem;
            left: 1.5rem;
            z-index: 50;
        }
        .back-link:hover {
            color: #f8fafc;
        }
        @media (max-width: 640px) {
            .back-link {
                top: 1rem;
                left: 1rem;
            }
        }
    </style>

    <a href="{{ url('/') }}" class="back-link">
        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        Kembali ke Portal Internal
    </a>

    {{-- Branding / Identitas Aplikasi --}}

    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE, scopes: $this->getRenderHookScopes()) }}

    <x-filament-panels::form id="form" wire:submit="authenticate">
        {{ $this->form }}

        <x-filament-panels::form.actions :actions="$this->getCachedFormActions()" :full-width="$this->hasFullWidthFormActions()" />
    </x-filament-panels::form>

    {{ \Filament\Support\Facades\FilamentView::renderHook(\Filament\View\PanelsRenderHook::AUTH_LOGIN_FORM_AFTER, scopes: $this->getRenderHookScopes()) }}
</x-filament-panels::page.simple>
