<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/images/favicon.png">
    <title>{{ $code }} · Raypack ERP</title>
    @vite(['resources/css/app.css'])
</head>
<body class="night flex min-h-dvh items-center justify-center p-4">
<main class="glass-dark w-full max-w-md p-8 text-center">
    <p class="font-serif text-6xl text-terracotta">{{ $code }}</p>
    <h1 class="mt-3 text-2xl text-white">{{ $title }}</h1>
    <p class="mt-2 text-sm text-white/65">{{ $message }}</p>
    <a href="{{ url('/dashboard') }}" class="btn btn-primary mt-6">Kembali ke Dashboard</a>
</main>
</body>
</html>
