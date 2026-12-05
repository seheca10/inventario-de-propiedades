@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
    <h1>Panel de administración</h1>
@stop

@section('content')

    {{-- Solo Super Administrador: errores del sistema en las últimas 24 horas. --}}
    @can(\App\Support\CatalogoPermisos::VER_REGISTROS)
        @php
            $erroresRecientes = \App\Models\RegistroSistema::where('tipo', \App\Models\RegistroSistema::TIPO_ERROR)
                ->where('created_at', '>=', now()->subDay())->count();
        @endphp
        @if ($erroresRecientes > 0)
            <div class="alert alert-danger d-flex justify-content-between align-items-center flex-wrap" style="gap: 8px; border: 0; border-radius: 10px">
                <span><i class="fas fa-bug mr-2"></i><strong>{{ $erroresRecientes }}</strong> {{ $erroresRecientes === 1 ? 'error registrado' : 'errores registrados' }} en las últimas 24 horas.</span>
                <a href="{{ route('registro-sistema.index', ['tipo' => 'error', 'desde' => now()->subDay()->toDateString()]) }}" class="btn btn-sm btn-light">Ver registro</a>
            </div>
        @endif
    @endcan

    <div class="row">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <p class="text-center font-weight-bold">Inventarios por tipo de propiedad</p>
                </div>
                <div class="card-body">
                    <canvas id="grafico-tipos" height="220"></canvas>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <p class="text-center font-weight-bold">Cantidad de inventarios por asesor en los ultimos 30 días</p>
                </div>
                <div class="card-body">
                    <canvas id="grafico-asesores" height="220"></canvas>
                </div>
            </div>
        </div>

        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <p class="text-center font-weight-bold">Inventarios de esta semana</p>
                </div>
                <div class="card-body">

                    <table class="table text-center" id="inventarios">
                      <thead>
                        <tr>
                          <th scope="col">Fecha</th>
                          <th scope="col">N° contrato</th>
                          <th scope="col">Arrendatario</th>
                          <th scope="col">Asesor</th>
                          <th scope="col">Condominio</th>
                          <th scope="col">Estado</th>
                          <th scope="col">Observaciones</th>
                          <th scope="col">Acciones</th>
                        </tr>
                      </thead>
                      <tbody>
                        @foreach ($inventarios as $inventario)
                          <tr>
                            <th scope="row">{{ $inventario->created_at->format('d-m-y') }}</th>
                            <td>{{ $inventario->numero_contrato }}</td>
                            <td>{{ $inventario->arrendatario }}</td>
                            <td>
                              <span class="badge badge-warning">{{ $inventario->nombre_asesor }}</span>
                            </td>
                            <td>{{ $inventario->condominio }}</td>
              
                            <td>          
              
                              @switch($inventario->getEstado())
                                @case('pendiente_propiedad')
                                  <span class="badge badge-warning"><i class="fas fa-hand-point-right"></i> Pdte. info propiedad</span>
                                  @break
                                @case('pendiente_habitaciones')
                                  <span class="badge badge-warning"><i class="fas fa-hand-point-right"></i> Pdte. info habitaciones</span>
                                  @break
                                @case('pendiente_firma')
                                  <span class="badge badge-warning">Pendiente de firma</span>
                                  @break
                                @default
                                  <span class="badge badge-success">Firmado</span>
                              @endswitch
              
                            </td>
              
                            {{-- <td>
                              @if ($inventario->propiedad->observaciones->count() > 0 )
                                  <a href="{{ route('ver-observacion', $inventario) }}" target="_blank">
                                    <span class="badge badge-info"><i class="fas fa-camera"></i> Ver observaciones</span>
                                  </a>
                              @else
                                <span class="badge badge-primary"><i class="fas fa-thumbs-up"></i> Sin observaciones</span>
                              @endif
                            </td> --}}
              
                            <td>
              
                              @php $estado = $inventario->getEstado(); @endphp
                              @switch($estado)
                                @case('pendiente_propiedad')
                                @case('pendiente_habitaciones')
                                @case('pendiente_firma')
                                  @can('update', $inventario)
                                    @if ($estado !== 'pendiente_firma')
                                      {{-- Inventarios a medias (incluidos los de v1) se completan con el formulario nuevo --}}
                                      <a href="{{ route('inventarios.editar', $inventario) }}" class="badge badge-success"><i class="fas fa-hand-point-right"></i> Continuar</a>
                                    @else
                                      <a href="{{ route('sign-document', $inventario) }}" class="badge badge-success"><i class="fas fa-pen-fancy"></i> FIRMAR</a>
                                    @endif
                                  @else
                                    <span class="badge badge-light text-muted"><i class="fas fa-hourglass-half"></i> En proceso</span>
                                  @endcan
                                  @break
                                @default
                                  <a href="{{ route('view-document', $inventario) }}" class="badge badge-primary" target="_blank"><i class="fas fa-eye"></i> VER</a>
                                  <a href="{{ route('download-document', $inventario) }}" class="badge badge-success" target="_blank"><i class="fas fa-cloud-download-alt"></i> DESCARGAR</a>
                              @endswitch
              
                            </td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
              
                  </div>
            </div>
        </div>
    </div>

@stop

@section('css')

@stop

@section('js')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.1/Chart.min.js" charset="utf-8"></script>
    <script>
        // Datos calculados en DashboardController (sin el paquete consoletvs/charts, abandonado).
        (function () {
            const tipos = @json($graficoTipos);
            const asesores = @json($graficoAsesores);

            new Chart(document.getElementById('grafico-tipos'), {
                type: 'pie',
                data: { labels: tipos.labels, datasets: [{ data: tipos.data, backgroundColor: tipos.colors }] },
                options: { responsive: true }
            });

            new Chart(document.getElementById('grafico-asesores'), {
                type: 'bar',
                data: { labels: asesores.labels, datasets: [{ label: 'Inventarios', data: asesores.data, backgroundColor: asesores.colors }] },
                options: { responsive: true, legend: { display: false }, scales: { yAxes: [{ ticks: { beginAtZero: true, precision: 0 } }] } }
            });
        })();
    </script>
    <script>        
        $(document).ready(function() {
            $('#inventarios').DataTable({
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.11.3/i18n/es_es.json'
                },
                responsive: true,
            });
        });
    </script>
@stop