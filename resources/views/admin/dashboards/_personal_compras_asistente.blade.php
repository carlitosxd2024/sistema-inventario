<div class="row">
    {{-- Mis Compras --}}
    <div class="col-lg-3 col-6">
        <div class="small-box bg-primary shadow">
            <div class="inner">
                <h3>{{ $mis_compras }}</h3>
                <p>Mis Solicitudes de Compra</p>
            </div>
            <div class="icon"><i class="fas fa-shopping-basket"></i></div>
            <a href="#" class="small-box-footer">Ver mis pedidos <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>

    {{-- Mis Suministros --}}
    <div class="col-lg-3 col-6">
        <div class="small-box bg-info shadow">
            <div class="inner">
                <h3>{{ $mis_suministros }}</h3>
                <p>Mis Pedidos de Suministro</p>
            </div>
            <div class="icon"><i class="fas fa-dolly"></i></div>
            <a href="#" class="small-box-footer">Ver estados <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>

    {{-- Mis Devoluciones --}}
    <div class="col-lg-3 col-6">
        <div class="small-box bg-warning shadow">
            <div class="inner">
                <h3>{{ $mis_devoluciones }}</h3>
                <p>Mis Devoluciones</p>
            </div>
            <div class="icon"><i class="fas fa-history"></i></div>
            <a href="#" class="small-box-footer">Historial <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>

    {{-- Solicitudes Temporales --}}
    <div class="col-lg-3 col-6">
        <div class="small-box bg-maroon shadow">
            <div class="inner">
                <h3>{{ $mis_temporales ?? 0 }}</h3>
                <p>Solicitudes Temporales</p>
            </div>
            <div class="icon"><i class="fas fa-clock"></i></div>
            <a href="#" class="small-box-footer">Gestionar <i class="fas fa-arrow-circle-right"></i></a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card card-outline card-primary shadow">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">Mis Solicitudes de Compra</h3>
            </div>
            <div class="card-body">
                <canvas id="misComprasChart" style="height: 250px;"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-outline card-info shadow">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">Mis Solicitudes de Suministro</h3>
            </div>
            <div class="card-body">
                <canvas id="misSuministrosChart" style="height: 250px;"></canvas>
            </div>
        </div>
    </div>
</div>
