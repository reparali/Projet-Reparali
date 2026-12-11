<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Activité en direct · demandes du garage</x-slot>
        <x-slot name="description">Actualisation automatique toutes les 20 secondes, sans recharger la page.</x-slot>
        <div wire:poll.20s class="space-y-3">
            @php
                $garageId = auth()->user()?->garage_id ?? 0;
                $garage = \App\Models\Garage::find($garageId);
                $events = \App\Models\GarageEvent::where('garage_id',$garageId)->latest()->limit(8)->get();
            @endphp
            @if($garage && $garage->slug)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-gray-900/5 p-4 dark:bg-white/5">
                    <div><div class="font-semibold">Votre site public est en ligne</div><div class="text-sm opacity-70">/partenaires/{{ $garage->slug }}</div></div>
                    <a href="{{ route('partners.show',['slug'=>$garage->slug]) }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white">Voir mon site ↗</a>
                </div>
            @endif
            @forelse($events as $event)
                <div class="flex items-center justify-between gap-3 border-b border-gray-200 py-3 dark:border-white/10">
                    <span class="text-sm">{{ $event->label }}</span>
                    <span class="text-xs opacity-60">{{ $event->created_at->diffForHumans() }}</span>
                </div>
            @empty
                <div class="py-6 text-sm opacity-70">Aucune activité récente. Les demandes de vos clients apparaîtront ici.</div>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
