<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Raypack ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center">
<form method="POST" action="{{ url('/login') }}" class="bg-white p-8 rounded-lg shadow w-full max-w-sm space-y-4">
    @csrf
    <h1 class="text-2xl font-bold text-center">Raypack ERP</h1>
    @if ($errors->any())
        <div class="rounded bg-rose-100 text-rose-800 px-3 py-2 text-sm">{{ $errors->first() }}</div>
    @endif
    <div>
        <label class="block text-sm mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" required autofocus class="w-full border rounded px-3 py-2">
    </div>
    <div>
        <label class="block text-sm mb-1">Password</label>
        <input type="password" name="password" required class="w-full border rounded px-3 py-2">
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> Ingat saya</label>
    <button class="w-full bg-slate-900 text-white rounded py-2 hover:bg-slate-700">Masuk</button>
</form>
</body>
</html>
