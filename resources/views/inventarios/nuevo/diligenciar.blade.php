@extends('layouts.app')

@section('title', 'Diligenciamiento de Inventario')

@section('content')
    @livewire('diligenciar-inventario')
@endsection

@section('css')
  @livewireStyles
@stop

@section('js')
  @livewireScripts
@stop