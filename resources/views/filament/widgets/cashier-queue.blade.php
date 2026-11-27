<x-filament-widgets::widget>
    <section
        wire:poll.60s
        aria-labelledby="cashier-queue-title"
        class="overflow-hidden rounded-xl bg-gray-900 text-gray-50 shadow-sm ring-1 ring-gray-950/10 dark:ring-white/10"
    >
        <header class="flex items-baseline justify-between gap-4 px-6 pt-5">
            <h2 id="cashier-queue-title" class="text-base font-semibold">Antrean kasir</h2>
            <p class="text-sm text-gray-300">Diperbarui {{ $updatedAt }}</p>
        </header>

        <ul class="grid grid-cols-2 lg:grid-cols-4">
            @foreach ($items as $item)
                <li class="border-white/10 [&:nth-child(n+3)]:border-t lg:[&:nth-child(n+3)]:border-t-0 [&:nth-child(even)]:border-l lg:[&:not(:first-child)]:border-l">
                    <a
                        href="{{ $item['url'] }}"
                        class="group flex h-full flex-col gap-1 px-6 pb-6 pt-4 outline-none transition-colors duration-150 hover:bg-white/5 focus-visible:bg-white/5 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-gray-300"
                    >
                        <span @class([
                            'font-display text-6xl font-semibold leading-none tabular-nums',
                            'text-gray-50' => $item['count'] > 0,
                            'text-gray-300/60' => $item['count'] === 0,
                        ])>{{ $item['count'] }}</span>

                        <span class="mt-2 font-semibold group-hover:underline group-hover:underline-offset-4">
                            {{ $item['label'] }}
                        </span>

                        <span @class([
                            'flex items-start gap-1.5 text-sm',
                            'text-warning-300' => $item['alert'],
                            'text-gray-300' => ! $item['alert'],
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
