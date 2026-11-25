@php
    $user = auth()->user();
    $managesRequests = $user->isAdmin() || $user->isStaff();
    $bookings = \App\Models\Booking::query()->with('facility')
        ->where('user_id', $user->id)
        ->where('start_time', '>=', now())->orderBy('start_time')->limit(5)->get();
    $requests = \App\Models\MaintenanceRequest::query()->with('facility')
        ->when(! $managesRequests, fn ($query) => $query->where('reported_by', $user->id))
        ->when($managesRequests, fn ($query) => $query->whereIn('status', ['open', 'in_progress']))
        ->latest()->limit(5)->get();
@endphp

<x-layouts::app :title="__('Dashboard')">
    <div class="mx-auto max-w-6xl space-y-8 py-4">
        <div class="flex flex-wrap items-end justify-between gap-5 rounded-2xl bg-[#e3f0e9] px-6 py-8 sm:px-8 dark:bg-teal-950/50">
            <div>
                <p class="text-sm font-medium text-teal-800 dark:text-teal-300">Campus facility booking</p>
                <h1 class="mt-3 text-3xl font-semibold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">Hello, {{ $user->name }}.</h1>
                <p class="mt-3 max-w-lg text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">Find a space, keep track of your bookings, and see how your reports are progressing.</p>
            </div>
            <flux:button variant="primary" icon="building-office" :href="route('facilities.index')" wire:navigate>Find a facility</flux:button>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between gap-3">
                    <flux:heading size="lg">Your upcoming bookings</flux:heading>
                    <flux:link :href="route('bookings.index')" wire:navigate>View all</flux:link>
                </div>
                <div class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($bookings as $booking)
                        <div class="flex items-start justify-between gap-3 py-4">
                            <div><p class="font-medium">{{ $booking->facility?->name ?? 'Facility unavailable' }}</p><p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $booking->start_time->format('d M Y, g:i A') }}</p></div>
                            <flux:badge size="sm" :color="match ($booking->status->value) { 'approved' => 'green', 'pending' => 'amber', 'rejected' => 'red', default => 'zinc' }">{{ ucfirst($booking->status->value) }}</flux:badge>
                        </div>
                    @empty
                        <p class="py-5 text-sm text-zinc-500 dark:text-zinc-400">No upcoming bookings yet. Find a facility to get started.</p>
                    @endforelse
                </div>
            </section>

            <section class="rounded-xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between gap-3">
                    <flux:heading size="lg">{{ $managesRequests ? 'Maintenance needing attention' : 'Your maintenance reports' }}</flux:heading>
                    <flux:link :href="route('maintenance.index')" wire:navigate>View all</flux:link>
                </div>
                <div class="mt-4 divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($requests as $request)
                        <div class="flex items-start justify-between gap-3 py-4">
                            <div><p class="font-medium">{{ $request->title }}</p><p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ $request->facility?->name ?? 'Facility unavailable' }} · {{ $request->created_at->format('d M Y') }}</p></div>
                            <flux:badge size="sm" :color="$request->status->value === 'resolved' ? 'green' : 'amber'">{{ ucfirst(str_replace('_', ' ', $request->status->value)) }}</flux:badge>
                        </div>
                    @empty
                        <p class="py-5 text-sm text-zinc-500 dark:text-zinc-400">{{ $managesRequests ? 'No maintenance reports need attention.' : 'You haven’t reported any maintenance problems yet.' }}</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-layouts::app>
