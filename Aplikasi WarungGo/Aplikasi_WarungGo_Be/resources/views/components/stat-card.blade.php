@props([
    'title' => '',
    'value' => '',
    'change' => null,
    'changeType' => 'increase',
    'icon' => null,
    'iconBg' => 'bg-emerald-100',
    'iconColor' => 'text-emerald-600'
])

<div {{ $attributes->merge(['class' => 'h-full bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-6']) }}>
    <div class="flex h-full items-start justify-between gap-4">
        <div class="min-w-0 flex-1">
            <p class="text-sm font-medium text-gray-500 dark:text-gray-400 leading-snug">{{ $title }}</p>
            <p class="mt-2 text-2xl xl:text-3xl font-bold text-gray-900 dark:text-white break-words leading-tight">{{ $value }}</p>

            @if($change !== null)
                <div class="mt-2 flex flex-wrap items-center gap-1">
                    @if($changeType === 'increase')
                        <svg class="h-4 w-4 shrink-0 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
                        </svg>
                        <span class="text-sm font-medium text-green-600 dark:text-green-400">{{ $change }}</span>
                    @elseif($changeType === 'decrease')
                        <svg class="h-4 w-4 shrink-0 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                        </svg>
                        <span class="text-sm font-medium text-red-600 dark:text-red-400">{{ $change }}</span>
                    @else
                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ $change }}</span>
                    @endif
                </div>
            @endif
        </div>

        @if($icon)
            <div class="flex h-12 w-12 shrink-0 items-center justify-center {{ $iconBg }} {{ $iconColor }} rounded-xl">
                {{ $icon }}
            </div>
        @endif
    </div>
</div>
