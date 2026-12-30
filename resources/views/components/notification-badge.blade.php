@props(['count' => 0])

<span {{ $attributes->merge(['class' => 'not-[.hidden]:inline-flex min-w-5 items-center justify-center rounded-full bg-red-600 px-1.5 text-xs font-semibold leading-5 text-white'.($count > 0 ? '' : ' hidden')]) }}
    data-notification-count aria-live="polite">{{ $count > 99 ? '99+' : $count }}</span>
