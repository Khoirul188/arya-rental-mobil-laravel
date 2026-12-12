<x-layouts.app :title="'Dashboard '.$role->label()">
    <header class="flex items-center justify-between bg-slate-900 px-6 py-4 text-white">
        <span class="font-bold">Arya Rental</span>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rounded border border-white/40 px-3 py-1 text-sm">Keluar</button>
        </form>
    </header>

    <main class="p-6">
        <h1 class="text-2xl font-bold">Dashboard {{ $role->label() }}</h1>
        <p class="mt-2 text-slate-600">Selamat datang, {{ auth()->user()->name }}.</p>
    </main>
</x-layouts.app>
