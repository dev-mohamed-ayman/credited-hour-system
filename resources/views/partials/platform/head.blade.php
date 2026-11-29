<meta charset="utf-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover"/>
<meta name="robots" content="noindex, nofollow"/>
<meta name="theme-color" content="#0e3426"/>
<meta name="csrf-token" content="{{ csrf_token() }}"/>
<title>{{ trim(($title ?? '') !== '' ? $title.' | '.$portalName : $portalName) }} — معاهد أبوقير العليا</title>

<link rel="icon" type="image/png" href="{{ asset('images/logo-icon.png') }}"/>
<link rel="preconnect" href="https://fonts.googleapis.com"/>
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
<link href="https://fonts.googleapis.com/css2?family=El+Messiri:wght@400;500;600;700&display=swap" rel="stylesheet"/>

<link rel="stylesheet" href="{{ asset('assets/vendor/fonts/iconify-icons.css') }}"/>
<link rel="stylesheet" href="{{ asset('assets/vendor/fonts/fontawesome.css') }}"/>
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/node-waves/node-waves.css') }}"/>
<link rel="stylesheet" href="{{ asset('assets/vendor/libs/sweetalert2/sweetalert2.css') }}"/>
<link rel="stylesheet" href="{{ asset('assets/vendor/css/core.css') }}"/>
<link rel="stylesheet" href="{{ asset('assets/css/brand.css') }}"/>
<link rel="stylesheet" href="{{ asset('assets/css/platform.css') }}?v={{ filemtime(public_path('assets/css/platform.css')) }}"/>

@stack('vendor-styles')
@livewireStyles

<script src="{{ asset('assets/vendor/js/helpers.js') }}"></script>
<script src="{{ asset('assets/js/config.js') }}"></script>
