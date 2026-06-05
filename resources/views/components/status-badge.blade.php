@props(['state'])

@php
$colorClasses = match($state->color()) {
    'amber' => 'bg-amber-100 text-amber-700',
    'blue'  => 'bg-blue-100 text-blue-700',
    'green' => 'bg-green-100 text-green-700',
    'red'   => 'bg-red-100 text-red-700',
    default => 'bg-gray-100 text-gray-700',
};
@endphp

<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $colorClasses }}">
    {{ $state->label() }}
</span>
