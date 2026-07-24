<div class="flex items-center gap-2 px-3 text-sm font-medium text-gray-500 dark:text-gray-400"
     x-data="{ time: '{{ now()->translatedFormat('d M Y H:i:s') }}' }"
     x-init="
        let serverTime = new Date('{{ now()->toIso8601String() }}');
        setInterval(() => {
            serverTime.setSeconds(serverTime.getSeconds() + 1);
            let day = serverTime.getDate().toString().padStart(2, '0');
            let months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
            let month = months[serverTime.getMonth()];
            let year = serverTime.getFullYear();
            let hours = serverTime.getHours().toString().padStart(2, '0');
            let minutes = serverTime.getMinutes().toString().padStart(2, '0');
            let seconds = serverTime.getSeconds().toString().padStart(2, '0');
            time = `${day} ${month} ${year} ${hours}:${minutes}:${seconds}`;
        }, 1000);
     "
     title="Waktu Server">
    <x-heroicon-o-clock class="w-5 h-5" />
    <span x-text="time"></span>
</div>
