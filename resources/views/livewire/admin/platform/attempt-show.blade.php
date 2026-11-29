<div>
    @push('vendor-styles')
        <link rel="stylesheet" href="{{ asset('assets/css/platform.css') }}?v={{ filemtime(public_path('assets/css/platform.css')) }}"/>
    @endpush
    @include('livewire.shared.attempt-show')
</div>
