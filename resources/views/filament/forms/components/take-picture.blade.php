{{-- <x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
> --}}
    {{-- <div
        x-data="{ state: $wire.$entangle(@js($getStatePath())) }"
        {{ $getExtraAttributeBag() }}
    > --}}
        {{-- Interact with the `state` property in Alpine.js --}}
    {{-- </div> --}}
{{-- </x-dynamic-component> --}}

<x-filament::modal>
    <x-slot name="trigger">
        <div class="fi-fo-field-content-col">
            {{-- Open Modal --}}
        </div>
    </x-slot>

    {{-- Modal content --}}
</x-filament::modal>


<div class="p-4 bg-gray-50 rounded-lg border">lala
    {{-- <video class="w-full rounded"></video> --}}
</div>



<div
    x-data="cameraField()"
    class="space-y-3"
>
    <video x-ref="video" autoplay class="w-full rounded"></video>

    <canvas x-ref="canvas" class="hidden"></canvas>

    <button type="button" @click="startCamera()">
        Start Camera
    </button>

    <button type="button" @click="capture()">
        Capture
    </button>

    <template x-if="image">
        <img :src="image" class="w-40 rounded">
    </template>

    <input type="hidden" {{ $attributes }} x-model="image">
</div>

<script>
function cameraField() {
    return {
        stream: null,
        image: null,

        async startCamera() {
            this.stream = await navigator.mediaDevices.getUserMedia({
                video: true
            });

            this.$refs.video.srcObject = this.stream;
        },

        capture() {
            const canvas = this.$refs.canvas;
            const video = this.$refs.video;

            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;

            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0);

            this.image = canvas.toDataURL('image/png');
        }
    }
}
</script>
