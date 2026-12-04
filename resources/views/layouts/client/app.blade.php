<!doctype html>
<html>

<head>
    <meta charset="utf-8" />
    <title>ERP</title>
    <!-- Meta Tags -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />
    <meta name="robots" content="index, follow" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <meta name="theme-color" content="#ffffff" />
    <meta name="msapplication-TileColor" content="#ffffff" />
    <link rel="icon" type="image/png" href="{{ asset('assets/favicon-lunaray.png') }}" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
     <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
{{-- stack ui css --}}
@stack('styles')

<body>
    <div class="min-h-full">
        <main>
            @yield('header')
            <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 ">
                @yield('content')
            </div>
        </main>
    </div>
</body>

@stack('scripts')

</html>
