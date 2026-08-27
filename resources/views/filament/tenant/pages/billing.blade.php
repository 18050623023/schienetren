<x-filament-panels::page>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
        <x-filament::section>
            <x-slot name="heading">Saldo Dompet</x-slot>
            <div class="text-3xl font-bold">Rp {{ number_format($wallet_balance, 0, ',', '.') }}</div>
        </x-filament::section>
        
        <x-filament::section>
            <x-slot name="heading">Poin Member</x-slot>
            <div class="text-3xl font-bold text-amber-500">{{ number_format($point_balance, 0, ',', '.') }} Pts</div>
        </x-filament::section>
    </div>

    <x-filament::section>
        <x-slot name="heading">Langganan Aktif</x-slot>
        @if($active_subscriptions->isEmpty())
            <p class="text-gray-500">Belum ada paket aktif.</p>
        @else
            <ul class="list-disc pl-5">
                @foreach($active_subscriptions as $sub)
                    <li>
                        <strong>{{ $sub->plan->name }}</strong> 
                        (Aktif sampai: {{ $sub->valid_until->format('d M Y') }})
                        @if($sub->auto_renew)
                            <span class="text-green-500 text-sm">- Auto Renew ON</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>

    @if($pending_subscriptions->isNotEmpty())
        <div class="mt-8">
            <x-filament::section>
                <x-slot name="heading">Menunggu Persetujuan Admin (Pending)</x-slot>
                <ul class="list-disc pl-5 text-yellow-600">
                    @foreach($pending_subscriptions as $sub)
                        <li><strong>{{ $sub->plan->name }}</strong> - Rp {{ number_format($sub->price_at_purchase) }}</li>
                    @endforeach
                </ul>
            </x-filament::section>
        </div>
    @endif
</x-filament-panels::page>
