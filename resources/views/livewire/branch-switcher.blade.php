<div>
    @if($canSwitchBranch && $tenant?->hasFeatureCode(\App\Enums\TenantFeature::MAX_BRANCH))

        <x-filament::input.wrapper>
            <x-filament::input.select 
                wire:model.live="setCurrentBranchId" 
                :disabled="!$canSwitchBranch"
            >
                <option value="">{{ __('Not Selected') }}</option>

                @foreach($branches as $branch)
                    <option value="{{ $branch['id'] }}" >
                        {{ $branch['name'] }}
                    </option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    @endif
</div>

