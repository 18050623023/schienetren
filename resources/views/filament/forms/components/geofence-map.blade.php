<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div
        {{-- x-data="{ state: $wire.$entangle(@js($getStatePath())) }"
        {{ $getExtraAttributeBag() }} --}}
    >
        {{-- Interact with the `state` property in Alpine.js --}}
    </div>



    <div
        x-data="geofenceMap({
            lat: $wire.entangle(@js('data.' . $latitudeField)),
            lng: $wire.entangle(@js('data.' . $longitudeField)),
            radius: (typeof $wire.data !== 'undefined' && 'attendance_radius' in $wire.data)
                    ? $wire.entangle('data.attendance_radius')
                    : 0,
            config: @js($config),
            permanentCircle: @json($permanentCircle),
            latCircle: '{{ $latCircle }}',
            lngCircle: '{{ $lngCircle }}',
            radCircle: '{{ $radCircle }}',

        })"
    >
        <div

            wire:ignore
            x-ref="map"
            style="height:400px"
        ></div>
    </div>

</x-dynamic-component>
