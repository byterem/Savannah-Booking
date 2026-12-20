@props(['stats'])
<div class="anim-stagger mb-4 grid grid-cols-3 gap-2.5 desk:mb-5 desk:grid-cols-4 desk:gap-3">
    <x-stat :value="$stats['bookings']" label="bookings" />
    <x-stat :value="$stats['guests']" label="guests" />
    <x-stat :value="$stats['tables_in_use'].' of '.\App\Models\DiningTable::count()" label="tables in use" class="hidden desk:block" />
    <x-stat :value="$stats['to_confirm']" label="to confirm" />
</div>
