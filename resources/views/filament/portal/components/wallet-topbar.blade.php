<div class="flex items-center gap-4 mx-4 border-l border-slate-900/10 dark:border-white/15 pl-4">
    <div class="text-sm font-medium text-gray-700 dark:text-gray-200 hidden sm:block">
        {{ __('Balance:') }} <span class="text-primary-600 dark:text-primary-400 font-bold">Rp {{ number_format(Auth::user()->wallet->balance ?? 0, 0, ',', '.') }}</span>
    </div>
    <x-filament::button href="/portal/billing" tag="a" size="sm" color="primary" outlined>
        {{ __('Top Up') }}
    </x-filament::button>
</div>
