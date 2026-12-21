<section {{ $attributes->class('rounded-2xl border border-zinc-200 bg-zinc-50 p-4 dark:border-white/10 dark:bg-white/5 sm:p-5') }} aria-label="{{ __('New order preview') }}" data-catalog-order-preview>
    <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">{{ __('New order preview') }}</h2>
    <div class="mt-3 min-w-0 text-sm text-zinc-700 dark:text-zinc-200">
        {{ $slot }}
    </div>
</section>
