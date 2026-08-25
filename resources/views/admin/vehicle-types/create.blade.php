<x-admin-layout title="Add Vehicle Type">
    <x-slot name="header">Add Vehicle Type</x-slot>

    <x-ui.card>
        <form method="POST" action="{{ route('admin.vehicle-types.store') }}">
            @csrf
            @include('admin.vehicle-types.form')
        </form>
    </x-ui.card>
</x-admin-layout>
