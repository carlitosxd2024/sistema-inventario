<div class="row">
    {{-- Caja de Productos --}}
    <div class="col-lg-3 col-12">
        <div class="small-box bg-info shadow">
            <div class="inner">
                <h3>{{ $total_items }}</h3>
                <p>Productos Registrados</p>
            </div>
            <div class="icon"><i class="fas fa-box-open"></i></div>
            <a href="{{ route('admin.Item.index') }}" class="small-box-footer">Ver Productos <i
                    class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>

    {{-- Caja de Bodegas --}}
    <div class="col-lg-3 col-12">
        <div class="small-box bg-success shadow">
            <div class="inner">
                <h3>{{ $total_bodegas }}</h3>
                <p>Bodegas Activas</p>
            </div>
            <div class="icon"><i class="fas fa-warehouse"></i></div>
            <a href="{{ route('admin.bodegas.index') }}" class="small-box-footer">Gestionar Bodegas <i
                    class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>

    {{-- Caja de Compras --}}
    <div class="col-lg-3 col-12">
        <div class="small-box bg-warning shadow">
            <div class="inner">
                <h3>{{ $compras_aprobadas }}</h3>
                <p>Compras Aprobadas</p>
            </div>
            <div class="icon"><i class="fas fa-shopping-cart"></i></div>
            <a href="{{ route('admin.solicitudes.index') }}" class="small-box-footer">Revisar Solicitudes <i
                    class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>

    {{-- Caja de Devoluciones (EXCLUSIVA ADMIN/BODEGA) --}}
    <div class="col-lg-3 col-12">
        <div class="small-box shadow" style="background-color: #17A2B8 !important; color:white !important;">
            <div class="inner">
                <h3>{{ $total_devoluciones }}</h3>
                <p>Devoluciones Registradas</p>
            </div>
            <div class="icon"><i class="fas fa-undo-alt"></i></div>
            <a href="{{ route('admin.devoluciones.index') }}" class="small-box-footer"
                style="color: rgba(255,255,255,0.8) !important;">Ver Devoluciones <i
                    class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
</div>

<div class="row">

    <div class="col-lg-4 col-md-12">
        <div class="card card-outline card-primary shadow">
            <div class="card-header border-0">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-boxes mr-1"></i> Variedad por Bodega
                </h3>
            </div>
            <div class="card-body">
                <div style="height: 300px;">
                    <canvas id="itemsBodegaChart"></canvas>
                </div>
            </div>
        </div>

    </div>

    <div class="col-lg-4 col-md-12">
        <div class="card card-outline card-info shadow">
            <div class="card-header border-0">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-shopping-cart mr-1"></i> Solicitudes de Compras
                </h3>
            </div>
            <div class="card-body">
                <div style="height: 300px;">
                    <canvas id="comprasEstadoChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4 col-md-12">
        <div class="card card-outline card-success shadow">
            <div class="card-header border-0">
                <h3 class="card-title font-weight-bold">
                    <i class="fas fa-truck-loading mr-1"></i> Solicitudes de Suministros
                </h3>
            </div>
            <div class="card-body">
                <div style="height: 300px;">
                    <canvas id="suministrosLineChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>
