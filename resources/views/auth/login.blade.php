<x-layouts.app title="Login - Arya Rental">
    <main class="flex min-h-screen items-center justify-center px-4">
        <form method="POST" action="{{ route('login') }}" class="w-full max-w-sm space-y-4 rounded-xl bg-white p-6 shadow">
            @csrf

            <h1 class="text-2xl font-bold text-slate-900">Arya Rental</h1>

            @if ($errors->any())
                <p role="alert" class="rounded bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</p>
            @endif

            <div>
                <label for="email" class="mb-1 block text-sm font-medium">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                       class="w-full rounded border border-slate-300 px-3 py-2">
            </div>

            <div>
                <label for="password" class="mb-1 block text-sm font-medium">Password</label>
                <input id="password" name="password" type="password" required
                       class="w-full rounded border border-slate-300 px-3 py-2">
            </div>

            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember"> Ingat saya
            </label>

            <button type="submit" class="w-full rounded bg-slate-900 py-2 font-semibold text-white hover:bg-slate-700">
                Masuk
            </button>
        </form>
    </main>
</x-layouts.app>
