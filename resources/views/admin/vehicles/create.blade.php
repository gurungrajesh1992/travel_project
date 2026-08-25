<x-admin-layout title="Add Vehicle">
    <x-slot name="header">Add Vehicle</x-slot>

    <form method="POST" action="{{ route('admin.vehicles.store') }}" enctype="multipart/form-data">
        @csrf
        @include('admin.vehicles.form')
    </form>
</x-admin-layout>
