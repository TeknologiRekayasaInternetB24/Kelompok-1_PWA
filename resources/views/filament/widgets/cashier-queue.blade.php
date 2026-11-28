@php
    // Kelas ditulis utuh (bukan "bg-{$tone}-500") supaya ikut ter-compile Tailwind.
    $tones = [
        'warning' => ['bar' => 'bg-warning-500', 'count' => 'text-warning-700 dark:text-warning-400'],
        'info' => ['bar' => 'bg-info-500', 'count' => 'text-info-700 dark:text-info-400'],
        'primary' => ['bar' => 'bg-primary-600 dark:bg-primary-400', 'count' => 'text-primary-700 dark:text-primary-400'],
        'danger' => ['bar' => 'bg-danger-500', 'count' => 'text-danger-700 dark:text-danger-400'],
    ];
@endphp

<x-filament-widgets::widget>
    <section wire:poll.60s aria-labelledby="cashier-queue-title">
        <header class="mb-3 flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
            <h2 id="cashier-queue-title" class="text-base font-semibold text-gray-950 dark:text-white">Antrean kasir</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Diperbarui {{ $updatedAt }}, otomatis tiap menit</p>
        </header>

        <div class="grid gap-4 lg:grid-cols-3">
            @foreach ($lanes as $key => $lane)
                @php $sequence = count($lane['steps']) > 1; @endphp

                <article
                    aria-labelledby="lane-{{ $key }}"
                    class="flex flex-col rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10"
                >
                    <header class="flex items-start gap-3 border-b border-gray-200 px-5 py-4 dark:border-white/10">
                        <x-filament::icon :icon="$lane['icon']" class="mt-0.5 h-5 w-5 shrink-0 text-gray-400 dark:text-gray-500" />
                        <div>
                            <h3 id="lane-{{ $key }}" class="text-sm font-semibold text-gray-950 dark:text-white">{{ $lane['title'] }}</h3>
                            <p class="text-sm text-gray-500 dark:text-gray-400">{{ $lane['note'] }}</p>
                        </div>
                    </header>

                    <ol class="flex-1 divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($lane['steps'] as $i => $step)
                            @php
                                $tone = $tones[$step['tone']];
                                $active = $step['count'] > 0;
                                $alert = $step['alert'] ?? false;
                            @endphp

                            <li>
                                <a
                                    href="{{ $step['url'] }}"
                                    class="relative flex items-center gap-4 px-5 py-4 outline-none transition duration-150 hover:bg-gray-50 focus-visible:bg-gray-50 focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary-600 dark:hover:bg-white/5 dark:focus-visible:bg-white/5"
                                >
                                    @if ($active)
                                        <span aria-hidden="true" class="absolute inset-y-3 left-0 w-1 rounded-r {{ $tone['bar'] }}"></span>
                                    @endif

                                    @if ($sequence)
                                        <span aria-hidden="true" @class([
                                            'flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold tabular-nums ring-1 ring-inset',
                                            'bg-gray-950 text-white ring-gray-950 dark:bg-white dark:text-gray-950 dark:ring-white' => $active,
                                            'text-gray-400 ring-gray-200 dark:text-gray-500 dark:ring-white/10' => ! $active,
                                        ])>{{ $i + 1 }}</span>
                                    @endif

                                    <span class="min-w-0 flex-1">
                                        <span @class([
                                            'block text-sm font-medium',
                                            'text-gray-950 dark:text-white' => $active,
                                            'text-gray-500 dark:text-gray-400' => ! $active,
                                        ])>
                                            @if ($sequence)<span class="sr-only">Langkah {{ $i + 1 }}: </span>@endif{{ $step['label'] }}
                                        </span>
                                        <span @class([
                                            'mt-0.5 flex items-start gap-1 text-sm',
                                            $tone['count'].' font-medium' => $alert,
                                            'text-gray-500 dark:text-gray-400' => ! $alert,
                                        ])>
                                            @if ($alert)
                                                <x-filament::icon icon="heroicon-m-exclamation-circle" class="mt-0.5 h-4 w-4 shrink-0" />
                                            @endif
                                            {{ $step['hint'] }}
                                        </span>
                                    </span>

                                    <span @class([
                                        'font-display text-3xl font-semibold leading-none tabular-nums',
                                        $tone['count'] => $active,
                                        'text-gray-300 dark:text-gray-600' => ! $active,
                                    ])>{{ $step['count'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ol>

                    @if ($lane['action'])
                        <footer class="border-t border-gray-200 px-5 py-4 dark:border-white/10">
                            <x-filament::button tag="a" :href="$lane['action']['url']" icon="heroicon-m-plus" class="w-full">
                                {{ $lane['action']['label'] }}
                            </x-filament::button>
                        </footer>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
</x-filament-widgets::widget>
