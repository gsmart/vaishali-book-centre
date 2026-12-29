@php
    $colours = [
        'draft' => 'bg-gray-100 text-gray-700',
        'submitted' => 'bg-amber-100 text-amber-800',
        'approved' => 'bg-green-100 text-green-800',
        'rejected' => 'bg-red-100 text-red-800',
        'new' => 'bg-amber-100 text-amber-800',
        'contacted' => 'bg-blue-100 text-blue-800',
        'active' => 'bg-green-100 text-green-800',
        'suspended' => 'bg-red-100 text-red-800',
        'changes' => 'bg-orange-100 text-orange-800',
        'waiting' => 'bg-amber-100 text-amber-800',
        'sent' => 'bg-green-100 text-green-800',
        'failed' => 'bg-red-100 text-red-800',
        'quoted' => 'bg-blue-100 text-blue-800',
        'accepted' => 'bg-amber-100 text-amber-800',
        'designing' => 'bg-indigo-100 text-indigo-800',
        'review' => 'bg-blue-100 text-blue-800',
        'delivered' => 'bg-green-100 text-green-800',
        'cancelled' => 'bg-gray-100 text-gray-700',
        'pending' => 'bg-amber-100 text-amber-800',
        'paid' => 'bg-green-100 text-green-800',
        'refunded' => 'bg-gray-100 text-gray-700',
        'closed' => 'bg-gray-100 text-gray-700',
    ];
@endphp
<span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $colours[$status->value] ?? 'bg-gray-100 text-gray-700' }}">{{ $status->label() }}</span>
