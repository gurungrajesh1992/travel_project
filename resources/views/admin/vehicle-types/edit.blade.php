<x-admin-layout title="Edit Vehicle Type">
    <x-slot name="header">Edit Vehicle Type</x-slot>

    <x-ui.card>
        <form method="POST" action="{{ route('admin.vehicle-types.update', $vehicleType) }}">
            @csrf
            @method('PUT')
            @include('admin.vehicle-types.form')
        </form>
    </x-ui.card>
</x-admin-layout>
