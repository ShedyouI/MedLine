@props(['order'])

@php
    $color = match ($order->status->title) {
        'подтверждена' => 'blue',
        'приём состоялся' => 'green',
        'отменена' => 'red',
        default => 'zinc',
    };
@endphp

<article {{ $attributes->class('rounded-xl border border-zinc-200 p-4 dark:border-zinc-700') }}>
    <header class="mb-3 flex flex-wrap items-start justify-between gap-2">
        <div class="min-w-0">
            <flux:heading level="2" class="break-words">{{ $order->specialization }} — {{ $order->doctor }}</flux:heading>
            <flux:text>
                <time datetime="{{ $order->date->toDateString() }}T{{ substr($order->time, 0, 5) }}">
                    {{ $order->date->format('d.m.Y') }}, {{ substr($order->time, 0, 5) }}
                </time>
            </flux:text>
        </div>
        @isset($status)
            {{ $status }}
        @else
            <flux:badge :color="$color">{{ $order->status->title }}</flux:badge>
        @endisset
    </header>

    <dl class="grid gap-x-6 gap-y-2 text-sm sm:grid-cols-[max-content_1fr]">
        {{ $slot }}
        <dt class="text-zinc-500">Причина обращения</dt>
        <dd class="min-w-0 break-words">{{ $order->reason }}</dd>
        <dt class="text-zinc-500">Способ оплаты</dt>
        <dd class="min-w-0 break-words">{{ $order->payment }}</dd>
    </dl>
</article>
