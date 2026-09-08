<x-customer-layout :title="__('Vehicle Booking :ref', ['ref' => $booking->booking_ref])">
    <x-slot name="header">{{ __('Vehicle Booking :ref', ['ref' => $booking->booking_ref]) }}</x-slot>

    <div class="space-y-6">
        <x-ui.card title="Vehicle">
            <p class="font-medium text-gray-900">{{ $booking->vehicle->name }}</p>
            <p class="text-sm text-gray-500 mt-1">
                {{ $booking->pickup_date->format('M j, Y') }} &ndash; {{ $booking->return_date->format('M j, Y') }}
            </p>
        </x-ui.card>

        <x-ui.card title="Pricing">
            <dl class="grid grid-cols-2 gap-y-2 text-sm">
                <dt class="text-gray-500">{{ __('Passengers') }}</dt>
                <dd class="text-gray-900">{{ $booking->num_passengers }}</dd>

                <dt class="text-gray-500">{{ __('Total') }}</dt>
                <dd class="text-gray-900 font-semibold">{{ number_format($booking->total_amount, 2) }}</dd>
            </dl>
        </x-ui.card>

        <x-ui.card title="Status">
            <div class="flex gap-3">
                <x-ui.badge :color="match($booking->booking_status) { 'confirmed' => 'green', 'cancelled' => 'red', 'completed' => 'blue', default => 'gray' }">{{ ucfirst($booking->booking_status) }}</x-ui.badge>
                <x-ui.badge :color="match($booking->payment_status) { 'paid' => 'green', 'partial' => 'yellow', 'refunded' => 'red', default => 'gray' }">{{ ucfirst($booking->payment_status) }}</x-ui.badge>
            </div>

            @if ($booking->cancellation_reason)
                <p class="mt-3 text-sm text-gray-600">{{ __('Cancellation reason: :reason', ['reason' => $booking->cancellation_reason]) }}</p>
            @endif
        </x-ui.card>

        <x-ui.card title="Payments">
            @forelse ($booking->payments as $payment)
                <div class="flex justify-between text-sm py-1">
                    <span>{{ $payment->payment_method }} &mdash; {{ $payment->created_at?->format('M j, Y') }}</span>
                    <span class="font-medium">{{ number_format($payment->amount, 2) }} ({{ __(ucfirst($payment->status)) }})</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">{{ __('No payments recorded yet.') }}</p>
            @endforelse
        </x-ui.card>
    </div>
</x-customer-layout>
