<div>
    @if($user->hasRole('owner') && $tenant->features['branch'])

        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="setCurrentBranchId">
                <option value="0" >Not Selected</option>

                @foreach($branches as $branch)
                    <option value="{{ $branch['id'] }}" >
                        {{ $branch['name'] }}
                    </option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    @endif
</div>

