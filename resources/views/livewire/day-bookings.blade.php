<div>
    @if ($showPicker)
        <form method="GET" action="{{ route('owner.calendar') }}" class="mb-5 flex flex-wrap items-end gap-2 desk:gap-3">
            <x-field label="Pick a date" for="date" :error="$errors->first('date')" class="min-w-0">
                <x-input id="date" type="date" name="date" value="{{ $day->toDateString() }}" wire:model.live="date" class="w-48 min-w-0 desk:w-56" />
            </x-field>
            <x-button class="w-auto shrink-0 px-6">Show</x-button>
        </form>

        <p class="mb-3.5 text-lg font-semibold">{{ $day->format('l j F Y') }}</p>

        @if ($blockedToday)
            <div class="mb-5 rounded-card border border-warn-ink/30 bg-warn-bg p-4 text-warn-ink">
                <p class="font-semibold">This day is blocked{{ $blockedToday->reason ? ': '.$blockedToday->reason : '' }}.</p>
                <p class="mt-1 text-sm">The booking form refuses this date.</p>

                @php
                    $dayBookings = $bookings->where('status', '!=', 'cancelled');
                @endphp
                @if ($dayBookings->isNotEmpty())
                    <p class="mt-3 text-sm font-semibold">These bookings are still on this day. They are not cancelled.</p>
                    <ul class="mt-2 space-y-2 text-[15px] text-ink">
                        @foreach ($dayBookings as $booking)
                            <li class="flex flex-wrap items-center gap-2 rounded-field bg-card px-3 py-2">
                                <span class="min-w-0 break-words font-semibold">{{ $booking->starts_at->format('g:i A') }} · {{ $booking->name }}</span>
                                <span class="min-w-0 break-words text-muted">{{ $booking->party_size }} people · {{ $booking->phone }}</span>
                                <span class="ml-auto"><x-badge :status="$booking->status" /></span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-3 text-sm">Please call the guests or cancel each booking below.</p>
                @else
                    <p class="mt-3 text-sm">No bookings on this day.</p>
                @endif
            </div>
        @endif
    @endif

    <x-day-stats :stats="$stats" />

    {{-- Skeleton placeholder while the list loads for a new date. --}}
    <div wire:loading wire:target="date" aria-hidden="true" class="space-y-3">
        @foreach (range(1, 3) as $placeholder)
            <div class="rounded-card border border-line bg-card p-4">
                <div class="flex items-center justify-between gap-4">
                    <div class="skeleton h-4 w-20"></div>
                    <div class="skeleton h-6 w-24 rounded-pill"></div>
                </div>
                <div class="skeleton mt-3 h-4 w-2/3"></div>
                <div class="skeleton mt-2 h-4 w-1/2"></div>
            </div>
        @endforeach
    </div>

    <div wire:loading.remove wire:target="date">
        @if ($bookings->isEmpty())
            <div class="anim-row rounded-card border border-line bg-card px-5 py-10 text-center">
                <p class="font-serif text-xl font-bold text-ink">{{ $emptyMessage }}</p>
                <p class="mt-1 text-sm text-muted">When guests book online or by phone, they will appear here.</p>
                <div class="mt-5">
                    <x-button :href="route('owner.bookings.create')" class="w-full desk:w-auto">Add booking</x-button>
                </div>
            </div>
        @else
            @php
                $cols = 'desk:grid-cols-[72px_minmax(0,1fr)_88px_72px_108px_minmax(150px,220px)]';
            @endphp

            <div class="hidden gap-x-2.5 rounded-t-card border border-b-0 border-line bg-table-head px-4 py-3 text-[13px] font-semibold text-muted desk:grid {{ $cols }}">
                <span>Time</span>
                <span>Guest</span>
                <span>Party</span>
                <span>Table</span>
                <span>Status</span>
                <span>Action</span>
            </div>

            @foreach ($bookings as $booking)
                @php
                    $canConfirm = $booking->status === 'pending';
                    $canCancel = in_array($booking->status, ['pending', 'confirmed'], true);
                    $canDeposit = $booking->deposit_required && ! $booking->deposit_paid && auth()->user()->isOwner();
                    $canSeat = $statusActions && $booking->status === 'confirmed';
                    $canComplete = $statusActions && $booking->status === 'seated';
                    $canNoShow = $statusActions && in_array($booking->status, ['pending', 'confirmed'], true);
                @endphp

                <div wire:key="booking-{{ $booking->id }}"
                    class="anim-row mb-3.5 grid grid-cols-[auto_minmax(0,1fr)_auto] gap-x-3 gap-y-2 rounded-card border border-line bg-card p-4 transition-colors hover:border-field [grid-template-areas:'time_name_status''party_party_party''tables_tables_tables''phone_phone_phone''actions_actions_actions'] desk:mb-0 desk:grid-cols-[72px_minmax(0,1fr)_88px_72px_108px_minmax(150px,220px)] desk:items-center desk:gap-x-2.5 desk:gap-y-1 desk:rounded-none desk:border-t-0 desk:px-4 desk:py-3 desk:last:rounded-b-card desk:hover:bg-cream/60 desk:[grid-template-areas:'time_name_party_tables_status_actions''phone_name_party_tables_status_actions']">
                    <span class="[grid-area:time] whitespace-nowrap text-[17px] font-bold">{{ $booking->starts_at->format('g:i A') }}</span>

                    <span class="[grid-area:name] min-w-0 break-words text-[17px] font-bold">
                        <span class="font-normal text-muted desk:hidden" aria-hidden="true">· </span>{{ $booking->name }}
                        <span class="mt-0.5 block text-[13px] font-normal text-muted">Source: {{ $booking->sourceLabel() }}</span>
                        @if ($booking->special_requests)
                            <span class="mt-0.5 block text-[13px] font-normal text-ink">Requests: {{ $booking->special_requests }}</span>
                        @endif
                    </span>

                    <span class="[grid-area:status] justify-self-end desk:justify-self-start">
                        <x-badge :status="$booking->status" />
                    </span>

                    <span class="[grid-area:party] text-[15px] text-muted">
                        <span class="block">{{ $booking->party_size }} people</span>
                        @if ($booking->deposit_required)
                            <span class="block text-[13px] {{ $booking->deposit_paid ? 'font-semibold text-brand' : 'text-warn-ink' }}">
                                deposit {{ $booking->deposit_paid ? 'paid' : 'due' }}
                            </span>
                        @endif
                    </span>

                    <span class="[grid-area:tables] min-w-0 justify-self-end break-words text-sm text-muted desk:justify-self-start">
                        {{ $booking->tables->pluck('name')->implode(' + ') }}
                    </span>

                    <span class="[grid-area:phone] min-w-0 break-words text-[15px] text-muted desk:text-[13px]">{{ $booking->phone }}</span>

                    <div class="[grid-area:actions] mt-2 flex flex-wrap gap-2 empty:hidden desk:mt-0 desk:gap-1.5 desk:justify-end">
                        @if ($canConfirm)
                            @php $target = 'confirm('.$booking->id.')'; @endphp
                            <x-button type="button" wire:click="confirm({{ $booking->id }})" wire:loading.attr="disabled" wire:target="{{ $target }}"
                                class="min-w-0 flex-1 whitespace-nowrap desk:min-h-10 desk:flex-none desk:px-2.5 desk:py-1.5 desk:text-[13px]">
                                <svg wire:loading wire:target="{{ $target }}" class="mr-1.5 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25" />
                                    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                                Confirm
                            </x-button>
                        @endif

                        @if ($canSeat)
                            @php $target = 'seat('.$booking->id.')'; @endphp
                            <x-button type="button" wire:click="seat({{ $booking->id }})" wire:loading.attr="disabled" wire:target="{{ $target }}"
                                class="min-w-0 flex-1 whitespace-nowrap desk:min-h-10 desk:flex-none desk:px-2.5 desk:py-1.5 desk:text-[13px]">
                                <svg wire:loading wire:target="{{ $target }}" class="mr-1.5 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25" />
                                    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                                Seated
                            </x-button>
                        @endif

                        @if ($canComplete)
                            @php $target = 'complete('.$booking->id.')'; @endphp
                            <x-button type="button" wire:click="complete({{ $booking->id }})" wire:loading.attr="disabled" wire:target="{{ $target }}"
                                class="min-w-0 flex-1 whitespace-nowrap desk:min-h-10 desk:flex-none desk:px-2.5 desk:py-1.5 desk:text-[13px]">
                                <svg wire:loading wire:target="{{ $target }}" class="mr-1.5 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25" />
                                    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                                Completed
                            </x-button>
                        @endif

                        @if ($canNoShow)
                            @php $target = 'noShow('.$booking->id.')'; @endphp
                            <x-button type="button" variant="secondary" wire:click="noShow({{ $booking->id }})" wire:loading.attr="disabled" wire:target="{{ $target }}"
                                class="min-w-0 flex-1 whitespace-nowrap desk:min-h-10 desk:flex-none desk:px-2.5 desk:py-1.5 desk:text-[13px]">
                                <svg wire:loading wire:target="{{ $target }}" class="mr-1.5 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25" />
                                    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                                No-show
                            </x-button>
                        @endif

                        @if ($canCancel)
                            @php $target = 'cancel('.$booking->id.')'; @endphp
                            <x-button type="button" variant="secondary" wire:click="cancel({{ $booking->id }})" wire:loading.attr="disabled" wire:target="{{ $target }}"
                                class="min-w-0 flex-1 whitespace-nowrap desk:min-h-10 desk:flex-none desk:px-2.5 desk:py-1.5 desk:text-[13px]">
                                <svg wire:loading wire:target="{{ $target }}" class="mr-1.5 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25" />
                                    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                                {{ $canConfirm ? 'Decline' : 'Cancel' }}
                            </x-button>
                        @endif

                        @if ($canDeposit)
                            @php $target = 'deposit('.$booking->id.')'; @endphp
                            <x-button type="button" variant="secondary" wire:click="deposit({{ $booking->id }})" wire:loading.attr="disabled" wire:target="{{ $target }}"
                                class="min-w-0 flex-1 whitespace-nowrap desk:min-h-10 desk:flex-none desk:px-2.5 desk:py-1.5 desk:text-[13px]">
                                <svg wire:loading wire:target="{{ $target }}" class="mr-1.5 h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" class="opacity-25" />
                                    <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
                                </svg>
                                Mark deposit paid
                            </x-button>
                        @endif
                    </div>
                </div>
            @endforeach
        @endif
    </div>
</div>
