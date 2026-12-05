@extends('layouts.app')

@section('title', 'Editar inventario')

@section('content')
    {{-- Mismo formulario que el diligenciamiento, en modo edición (con borrador y respaldo offline). --}}
    @livewire('diligenciar-inventario', ['inventarioId' => $inventory])
@endsection
