@php
    // Kelas ditulis utuh (bukan "bg-{$tone}-50") supaya ikut ter-compile Tailwind.
    $tones = [
        'warning' => ['tile' => 'bg-warning-50 text-warning-600 ring-warning-600/10 dark:bg-warning-400/10 dark:text-warning-400', 'hint' => 'text-warning-700 dark:text-warning-400', 'bar' => 'bg-warning-500'],
        'info' => ['tile' => 'bg-info-50 text-info-600 ring-info-600/10 dark:bg-info-400/10 dark:text-info-400', 'hint' => 'text-info-700 dark:text-info-400', 'bar' => 'bg-info-500'],
        'primary' => ['tile' => 'bg-primary-50 text-primary-600 ring-primary-600/10 dark:bg-primary-400/10 dark:text-primary-400', 'hint' => 'text-primary-700 dark:text-primary-400', 'bar' => 'bg-primary-500'],
        'danger' => ['tile' => 'bg-danger-50 text-danger-600 ring-danger-600/10 dark:bg-danger-400/10 dark:text-danger-400', 'hint' => 'text-danger-700 dark:text-danger-400', 'bar' => 'bg-danger-500'],
    ];
    $muted = 'bg-gray-100 text-gray-400 ring-gray-950/5 dark:bg-white/5 dark:text-gray-500';
@endphp

<x-filament-widgets::widget>
    <section wire:poll.60s aria-labelledby="cashier-queue-title">
        <header class="mb-3 flex items-baseline justify-between gap-4">
            <h2 id="cashier-queue-title" class="text-base font-semibold text-gray-950 dark:text-white">Antrean kasir</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Diperbarui {{ $updatedAt }}, otomatis tiap menit</p>
        </header>

        <ul class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($items as $item)
                @php
                    $tone = $tones[$item['tone']];
                    $active = $item['count'] > 0;
                @endphp

                <li>
                    <a
                        href="{{ $item['url'] }}"
                        class="group relative flex h-full flex-col overflow-hidden rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-950/5 outline-none transition duration-150 hover:shadow-md hover:ring-gray-950/10 focus-visible:ring-2 focus-visible:ring-primary-600 dark:bg-gray-900 dark:ring-white/10 dark:hover:ring-white/20"
                    >
                        @if ($active)
                            <span aria-hidden="true" class="absolute inset-x-0 top-0 h-1 {{ $tone['bar'] }}"></span>
                        @endif

                        <span class="flex items-start justify-between gap-3">
                            <span class="text-sm font-medium text-gray-600 dark:text-gray-300">{{ $item['label'] }}</span>
                            <span class="rounded-lg p-2 ring-1 ring-inset {{ $active ? $tone['tile'] : $muted }}">
                                <x-filament::icon :icon="$item['icon']" class="h-5 w-5" />
                            </span>
                        </span>

                        <span @class([
                            'mt-1 font-display text-5xl font-semibold leading-none tabular-nums',
                            'text-gray-950 dark:text-white' => $active,
                            'text-gray-300 dark:text-gray-600' => ! $active,
                        ])>{{ $item['count'] }}</span>

                        <span @class([
                            'mt-4 flex items-start gap-1.5 text-sm',
                            $tone['hint'].' font-medium' => $item['alert'],
                            'text-gray-500 dark:text-gray-400' => ! $item['alert'],
                        ])>
                            @if ($item['alert'])
                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="mt-0.5 h-4 w-4 shrink-0" />
                            @endif
                            {{ $item['hint'] }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
</x-filament-widgets::widget>
