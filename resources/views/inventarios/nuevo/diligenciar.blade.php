@extends('layouts.app')

@section('title', 'Diligenciamiento de inventario')

@section('content')
    {{-- ?borrador=ID retoma un inventario en curso (ver "Inventarios en curso" en el paso 1). --}}
    @livewire('diligenciar-inventario', ['borrador' => $borradorId])
@endsection
