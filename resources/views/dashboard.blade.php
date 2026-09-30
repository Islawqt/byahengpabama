<x-app-layout>
    <div class="min-h-screen bg-[#f5f5f3] text-zinc-900">

        {{-- Header --}}
        <header class="border-b border-zinc-200 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-6 py-5 lg:px-8">

                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-red-700 text-sm font-bold text-white">
                        BP
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-red-700">
                            ByahengPabama
                        </p>

                        <h1 class="text-xl font-semibold tracking-tight">
                            Operations Dashboard
                        </h1>
                    </div>
                </div>

                <div class="flex items-center gap-4">

                    <div class="hidden text-right sm:block">
                        <p class="text-sm font-medium">
                            {{ Auth::user()->name }}
                        </p>

                        <p class="text-xs text-zinc-500">
                            {{ now()->format('F d, Y') }}
                        </p>
                    </div>

                    <div class="relative">
                        <span class="absolute -right-0.5 -top-0.5 h-2.5 w-2.5 rounded-full bg-green-500 ring-2 ring-white"></span>

                        <div class="flex h-10 w-10 items-center justify-center rounded-full bg-zinc-900 text-sm font-semibold text-white">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>
                    </div>

                </div>

            </div>
        </header>


        {{-- Main --}}
        <main class="mx-auto max-w-7xl px-6 py-8 lg:px-8">

            {{-- Welcome --}}
            <section class="mb-8 flex flex-col justify-between gap-5 md:flex-row md:items-end">

                <div>
                    <p class="mb-1 text-sm text-zinc-500">
                        Transport operations
                    </p>

                    <h2 class="text-3xl font-semibold tracking-tight">
                        Good morning, {{ Auth::user()->name }}.
                    </h2>

                    <p class="mt-2 max-w-2xl text-sm leading-6 text-zinc-500">
                        Monitor bus operations, routes, passenger tracking, and field activity from one central dashboard.
                    </p>
                </div>

                <div class="flex items-center gap-2 rounded-full border border-zinc-200 bg-white px-4 py-2 text-sm shadow-sm">
                    <span class="h-2 w-2 rounded-full bg-green-500"></span>
                    <span class="font-medium">
                        System operational
                    </span>
                </div>

            </section>


            {{-- Statistics --}}
            <section class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">

                {{-- Active buses --}}
                <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
                    <div class="flex items-start justify-between">
                        <p class="text-xs font-semibold uppercase tracking-wider text-zinc-400">
                            Active buses
                        </p>

                        <span class="rounded-lg bg-green-50 px-2 py-1 text-xs font-semibold text-green-700">
                            LIVE
                        </span>
                    </div>

                    <p class="mt-4 text-3xl font-semibold tracking-tight">
                        08
                    </p>

                    <p class="mt-1 text-xs text-zinc-400">
                        Currently operating
                    </p>
                </div>


                {{-- On route --}}
                <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-zinc-400">
                        On route
                    </p>

                    <p class="mt-4 text-3xl font-semibold tracking-tight">
                        05
                    </p>

                    <p class="mt-1 text-xs text-zinc-400">
                        Buses currently moving
                    </p>
                </div>


                {{-- At stop --}}
                <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-zinc-400">
                        At stop
                    </p>

                    <p class="mt-4 text-3xl font-semibold tracking-tight text-amber-600">
                        02
                    </p>

                    <p class="mt-1 text-xs text-zinc-400">
                        Waiting or loading
                    </p>
                </div>


                {{-- Offline --}}
                <div class="rounded-2xl border border-zinc-200 bg-white p-5 shadow-sm">
                    <p class="text-xs font-semibold uppercase tracking-wider text-zinc-400">
                        Offline
                    </p>

                    <p class="mt-4 text-3xl font-semibold tracking-tight text-red-700">
                        01
                    </p>

                    <p class="mt-1 text-xs text-zinc-400">
                        Requires attention
                    </p>
                </div>

            </section>


            {{-- Main operations --}}
            <section class="mb-6 grid gap-6 lg:grid-cols-[1.5fr_0.8fr]">

                {{-- Bus operations --}}
                <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm">

                    <div class="flex items-center justify-between border-b border-zinc-100 px-6 py-5">

                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-zinc-400">
                                Live operations
                            </p>

                            <h3 class="mt-1 text-lg font-semibold">
                                Bus activity
                            </h3>
                        </div>

                        <span class="flex items-center gap-2 text-xs font-medium text-green-700">
                            <span class="h-2 w-2 rounded-full bg-green-500"></span>
                            Tracking active
                        </span>

                    </div>


                    <div class="divide-y divide-zinc-100">

                        {{-- Bus 001 --}}
                        <div class="flex items-center gap-4 px-6 py-5">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-xs font-bold text-red-700">
                                01
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-sm font-semibold">
                                        PB-001
                                    </p>

                                    <span class="rounded-full bg-green-50 px-2.5 py-1 text-[11px] font-semibold text-green-700">
                                        MOVING
                                    </span>
                                </div>

                                <p class="mt-1 text-xs text-zinc-500">
                                    CDO → Valencia → Davao
                                </p>
                            </div>

                            <div class="hidden text-right sm:block">
                                <p class="text-xs font-medium">
                                    Valencia
                                </p>

                                <p class="mt-1 text-[11px] text-zinc-400">
                                    Updated 2 min ago
                                </p>
                            </div>

                        </div>


                        {{-- Bus 002 --}}
                        <div class="flex items-center gap-4 px-6 py-5">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-xs font-bold text-red-700">
                                02
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-sm font-semibold">
                                        PB-002
                                    </p>

                                    <span class="rounded-full bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-700">
                                        AT STOP
                                    </span>
                                </div>

                                <p class="mt-1 text-xs text-zinc-500">
                                    Davao → Valencia → CDO
                                </p>
                            </div>

                            <div class="hidden text-right sm:block">
                                <p class="text-xs font-medium">
                                    Valencia Terminal
                                </p>

                                <p class="mt-1 text-[11px] text-zinc-400">
                                    Updated 1 min ago
                                </p>
                            </div>

                        </div>


                        {{-- Bus 003 --}}
                        <div class="flex items-center gap-4 px-6 py-5">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-red-50 text-xs font-bold text-red-700">
                                03
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-sm font-semibold">
                                        PB-003
                                    </p>

                                    <span class="rounded-full bg-green-50 px-2.5 py-1 text-[11px] font-semibold text-green-700">
                                        MOVING
                                    </span>
                                </div>

                                <p class="mt-1 text-xs text-zinc-500">
                                    CDO → Valencia
                                </p>
                            </div>

                            <div class="hidden text-right sm:block">
                                <p class="text-xs font-medium">
                                    Maramag
                                </p>

                                <p class="mt-1 text-[11px] text-zinc-400">
                                    Updated 3 min ago
                                </p>
                            </div>

                        </div>


                        {{-- Bus 004 --}}
                        <div class="flex items-center gap-4 px-6 py-5">

                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-zinc-100 text-xs font-bold text-zinc-500">
                                04
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-sm font-semibold">
                                        PB-004
                                    </p>

                                    <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-[11px] font-semibold text-zinc-500">
                                        OFFLINE
                                    </span>
                                </div>

                                <p class="mt-1 text-xs text-zinc-500">
                                    Valencia → Davao
                                </p>
                            </div>

                            <div class="hidden text-right sm:block">
                                <p class="text-xs font-medium text-zinc-500">
                                    Last location
                                </p>

                                <p class="mt-1 text-[11px] text-zinc-400">
                                    18 min ago
                                </p>
                            </div>

                        </div>

                    </div>

                </div>


                {{-- Quick actions --}}
                <div class="rounded-2xl bg-zinc-900 p-6 text-white shadow-sm">

                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-zinc-400">
                        Quick access
                    </p>

                    <h3 class="mt-1 text-lg font-semibold">
                        Operations
                    </h3>

                    <div class="mt-6 space-y-3">

                        {{-- Passenger tracking --}}
                        <a href="{{ route('passenger') }}"
                           class="block rounded-xl bg-white p-4 text-zinc-900 transition hover:bg-zinc-100">

                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-semibold">
                                        Passenger Tracking
                                    </p>

                                    <p class="mt-1 text-xs text-zinc-500">
                                        Open the public tracking view
                                    </p>
                                </div>

                                <span class="text-lg">
                                    →
                                </span>
                            </div>

                        </a>


                        {{-- Inspector --}}
                        <a href="{{ route('inspector') }}"
                           class="block rounded-xl border border-zinc-700 p-4 transition hover:bg-zinc-800">

                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-semibold">
                                        Inspector Operations
                                    </p>

                                    <p class="mt-1 text-xs text-zinc-400">
                                        Report field and route activity
                                    </p>
                                </div>

                                <span class="text-lg text-zinc-400">
                                    →
                                </span>
                            </div>

                        </a>


                        {{-- Admin --}}
                        <a href="{{ route('admin') }}"
                           class="block rounded-xl border border-zinc-700 p-4 transition hover:bg-zinc-800">

                            <div class="flex items-center justify-between">
                                <div>
                                    <p class="text-sm font-semibold">
                                        Administration
                                    </p>

                                    <p class="mt-1 text-xs text-zinc-400">
                                        Manage system operations
                                    </p>
                                </div>

                                <span class="text-lg text-zinc-400">
                                    →
                                </span>
                            </div>

                        </a>

                    </div>

                </div>

            </section>


            {{-- Route overview --}}
            <section class="mb-6 rounded-2xl border border-zinc-200 bg-white shadow-sm">

                <div class="border-b border-zinc-100 px-6 py-5">

                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-zinc-400">
                        Network overview
                    </p>

                    <h3 class="mt-1 text-lg font-semibold">
                        Main corridor
                    </h3>

                </div>


                <div class="px-6 py-8">

                    <div class="relative">

                        {{-- Connecting line --}}
                        <div class="absolute left-6 right-6 top-6 hidden h-0.5 bg-zinc-200 sm:block"></div>

                        <div class="relative grid gap-8 sm:grid-cols-4">

                            {{-- CDO --}}
                            <div class="flex items-center gap-3 sm:flex-col sm:text-center">

                                <div class="z-10 flex h-12 w-12 shrink-0 items-center justify-center rounded-full border-4 border-white bg-zinc-900 text-xs font-bold text-white shadow-sm">
                                    CDO
                                </div>

                                <div>
                                    <p class="text-sm font-semibold">
                                        Cagayan de Oro
                                    </p>

                                    <p class="mt-1 text-xs text-zinc-400">
                                        Terminal
                                    </p>
                                </div>

                            </div>


                            {{-- Valencia --}}
                            <div class="flex items-center gap-3 sm:flex-col sm:text-center">

                                <div class="z-10 flex h-12 w-12 shrink-0 items-center justify-center rounded-full border-4 border-white bg-red-700 text-xs font-bold text-white shadow-sm">
                                    VLC
                                </div>

                                <div>
                                    <p class="text-sm font-semibold">
                                        Valencia
                                    </p>

                                    <p class="mt-1 text-xs text-red-600">
                                        Active corridor
                                    </p>
                                </div>

                            </div>


                            {{-- Maramag --}}
                            <div class="flex items-center gap-3 sm:flex-col sm:text-center">

                                <div class="z-10 flex h-12 w-12 shrink-0 items-center justify-center rounded-full border-4 border-white bg-zinc-300 text-xs font-bold text-white shadow-sm">
                                    MAR
                                </div>

                                <div>
                                    <p class="text-sm font-semibold">
                                        Maramag
                                    </p>

                                    <p class="mt-1 text-xs text-zinc-400">
                                        Route stop
                                    </p>
                                </div>

                            </div>


                            {{-- Davao --}}
                            <div class="flex items-center gap-3 sm:flex-col sm:text-center">

                                <div class="z-10 flex h-12 w-12 shrink-0 items-center justify-center rounded-full border-4 border-white bg-zinc-900 text-xs font-bold text-white shadow-sm">
                                    DVO
                                </div>

                                <div>
                                    <p class="text-sm font-semibold">
                                        Davao City
                                    </p>

                                    <p class="mt-1 text-xs text-zinc-400">
                                        Terminal
                                    </p>
                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </section>


            {{-- Recent activity --}}
            <section class="grid gap-6 lg:grid-cols-[1.3fr_0.7fr]">

                {{-- Activity --}}
                <div class="rounded-2xl border border-zinc-200 bg-white shadow-sm">

                    <div class="border-b border-zinc-100 px-6 py-5">

                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-zinc-400">
                            System activity
                        </p>

                        <h3 class="mt-1 text-lg font-semibold">
                            Recent updates
                        </h3>

                    </div>


                    <div class="divide-y divide-zinc-100">

                        <div class="flex items-start gap-4 px-6 py-5">

                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-green-50 text-sm font-bold text-green-700">
                                ✓
                            </div>

                            <div class="flex-1">
                                <p class="text-sm font-semibold">
                                    PB-001 location updated
                                </p>

                                <p class="mt-1 text-xs text-zinc-500">
                                    Bus currently operating on the CDO → Davao corridor.
                                </p>
                            </div>

                            <span class="text-xs text-zinc-400">
                                2m
                            </span>

                        </div>


                        <div class="flex items-start gap-4 px-6 py-5">

                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-red-50 text-sm font-bold text-red-700">
                                !
                            </div>

                            <div class="flex-1">
                                <p class="text-sm font-semibold">
                                    PB-004 lost GPS connection
                                </p>

                                <p class="mt-1 text-xs text-zinc-500">
                                    Last location was received approximately 18 minutes ago.
                                </p>
                            </div>

                            <span class="text-xs text-zinc-400">
                                18m
                            </span>

                        </div>


                        <div class="flex items-start gap-4 px-6 py-5">

                            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-zinc-100 text-sm font-bold text-zinc-700">
                                +
                            </div>

                            <div class="flex-1">
                                <p class="text-sm font-semibold">
                                    Route activity recorded
                                </p>

                                <p class="mt-1 text-xs text-zinc-500">
                                    Valencia route received a new operational update.
                                </p>
                            </div>

                            <span class="text-xs text-zinc-400">
                                31m
                            </span>

                        </div>

                    </div>

                </div>


                {{-- Account --}}
                <div class="rounded-2xl border border-zinc-200 bg-white p-6 shadow-sm">

                    <p class="text-xs font-semibold uppercase tracking-[0.16em] text-zinc-400">
                        Current session
                    </p>

                    <h3 class="mt-1 text-lg font-semibold">
                        Account
                    </h3>

                    <div class="mt-6 flex items-center gap-4">

                        <div class="flex h-12 w-12 items-center justify-center rounded-full bg-zinc-900 font-semibold text-white">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>

                        <div>
                            <p class="text-sm font-semibold">
                                {{ Auth::user()->name }}
                            </p>

                            <p class="text-xs text-zinc-500">
                                {{ Auth::user()->email }}
                            </p>
                        </div>

                    </div>

                    <a href="{{ route('profile.edit') }}"
                       class="mt-6 block w-full rounded-xl border border-zinc-200 px-4 py-3 text-center text-sm font-semibold transition hover:bg-zinc-50">
                        Account Settings
                    </a>

                    <form method="POST" action="{{ route('logout') }}" class="mt-3">
                        @csrf

                        <button type="submit"
                                class="w-full rounded-xl bg-red-700 px-4 py-3 text-sm font-semibold text-white transition hover:bg-red-800">
                            Sign Out
                        </button>
                    </form>

                </div>

            </section>

        </main>

    </div>
</x-app-layout>