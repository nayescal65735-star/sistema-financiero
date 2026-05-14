<?php
require_once '../admin/layout_header.php';
require_once '../../config/database.php';

// Cargar categorías
$stmtCat = $pdo->prepare("
    SELECT id, nombre, tipo
    FROM categorias
    WHERE usuario_id = ?
    AND estado='activo'
");

$stmtCat->execute([$_SESSION['user_id']]);

$cats = $stmtCat->fetchAll();
?>

<div class="content-header">
    <div class="container-fluid">

        <div class="row mb-2">

            <div class="col-sm-6">
                <h1 class="m-0">
                    Reportes e Insights Avanzados
                </h1>
            </div>

            <div class="col-sm-6 text-right">

                <a href="/sis-financiero/api/export.php?module=reportes&format=pdf"
                   target="_blank"
                   class="btn btn-outline-danger">

                    <i class="fas fa-file-pdf"></i>
                    Exportar PDF

                </a>

                <a href="/sis-financiero/api/export.php?module=reportes&format=excel"
                   target="_blank"
                   class="btn btn-outline-success">

                    <i class="fas fa-file-excel"></i>
                    Exportar Excel

                </a>

            </div>

        </div>

    </div>
</div>

<section class="content" id="report-content">

    <div class="container-fluid">

        <!-- FILTROS -->
        <div class="card card-outline card-primary">

            <div class="card-body">

                <form class="row"
                      onsubmit="loadReports(event)">

                    <!-- RANGO -->
                    <div class="col-md-3">

                        <label>
                            Rango de Tiempo
                        </label>

                        <select class="form-control"
                                id="fPeriodo">

                            <option value="semana_actual">
                                Semana Actual
                            </option>

                            <option value="mes_actual" selected>
                                Mes Actual
                            </option>

                            <option value="ano_actual">
                                Año Actual
                            </option>

                            <option value="personalizado">
                                Personalizado
                            </option>

                        </select>

                    </div>

                    <!-- FECHA DESDE -->
                    <div class="col-md-2 fechas-personalizadas"
                         style="display:none;">

                        <label>
                            Desde
                        </label>

                        <input type="date"
                               class="form-control"
                               id="fecha_inicio">

                    </div>

                    <!-- FECHA HASTA -->
                    <div class="col-md-2 fechas-personalizadas"
                         style="display:none;">

                        <label>
                            Hasta
                        </label>

                        <input type="date"
                               class="form-control"
                               id="fecha_fin">

                    </div>

                    <!-- CATEGORÍA -->
                    <div class="col-md-2">

                        <label>
                            Categoría
                        </label>

                        <select class="form-control"
                                id="fCat">

                            <option value="">
                                (Todas)
                            </option>

                            <?php foreach($cats as $c): ?>

                                <option value="<?php echo $c['id']; ?>">

                                    <?php echo $c['nombre']; ?>
                                    (<?php echo $c['tipo']; ?>)

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- ADMIN -->
                    <?php if ($_SESSION['role'] === 'admin'): ?>

                    <div class="col-md-2">

                        <label>
                            Usuario
                        </label>

                        <input type="number"
                               class="form-control"
                               id="fUserId"
                               placeholder="ID Usuario">

                    </div>

                    <?php endif; ?>

                    <!-- BOTÓN -->
                    <div class="col-md-1 d-flex align-items-end">

                        <button class="btn btn-primary w-100">

                            <i class="fas fa-search"></i>

                        </button>

                    </div>

                </form>

            </div>

        </div>

        <!-- INSIGHTS -->
        <div class="row"
             id="insights-container">
        </div>

        <!-- KPIs -->
        <div class="row">

            <!-- INGRESOS -->
            <div class="col">

                <div class="info-box bg-info">

                    <span class="info-box-icon text-white">
                        <i class="fas fa-money-bill-wave"></i>
                    </span>

                    <div class="info-box-content">

                        <span class="info-box-text text-white">
                            Ingresos
                        </span>

                        <span class="info-box-number text-white"
                              id="kpi_ingresos">

                            Bs 0.00

                        </span>

                    </div>

                </div>

            </div>

            <!-- GASTOS -->
            <div class="col">

                <div class="info-box bg-warning">

                    <span class="info-box-icon text-white">
                        <i class="fas fa-credit-card"></i>
                    </span>

                    <div class="info-box-content">

                        <span class="info-box-text text-white">
                            Gastos
                        </span>

                        <span class="info-box-number text-white"
                              id="kpi_gastos">

                            Bs 0.00

                        </span>

                    </div>

                </div>

            </div>

            <!-- AHORRO -->
            <div class="col">

                <div class="info-box bg-success">

                    <span class="info-box-icon text-white">
                        <i class="fas fa-piggy-bank"></i>
                    </span>

                    <div class="info-box-content">

                        <span class="info-box-text text-white">
                            Ahorro
                        </span>

                        <span class="info-box-number text-white"
                              id="kpi_ahorro">

                            Bs 0.00

                        </span>

                    </div>

                </div>

            </div>

            <!-- DEFICIT -->
            <div class="col">

                <div class="info-box bg-danger">

                    <span class="info-box-icon text-white">
                        <i class="fas fa-exclamation-triangle"></i>
                    </span>

                    <div class="info-box-content">

                        <span class="info-box-text text-white">
                            Déficit
                        </span>

                        <span class="info-box-number text-white"
                              id="kpi_gastos_altos">

                            Bs 0.00

                        </span>

                    </div>

                </div>

            </div>

            <!-- BALANCE -->
            <div class="col">

                <div class="info-box bg-primary">

                    <span class="info-box-icon text-white">
                        <i class="fas fa-wallet"></i>
                    </span>

                    <div class="info-box-content">

                        <span class="info-box-text text-white">
                            Balance
                        </span>

                        <span class="info-box-number text-white">

                            <span id="kpi_balance">
                                Bs 0.00
                            </span>

                            <span id="kpi_emocion"></span>

                        </span>

                    </div>

                </div>

            </div>

        </div>

        <!-- GRÁFICOS -->
        <div class="row">

            <!-- IZQUIERDA -->
            <div class="col-md-6">

                <!-- BARRAS -->
                <div class="card card-outline card-primary">

                    <div class="card-header">
                        <h3 class="card-title">
                            Comparativa Global
                        </h3>
                    </div>

                    <div class="card-body">

                        <canvas id="barChart"
                                style="height:250px">
                        </canvas>

                    </div>

                </div>

                <!-- DONUT -->
                <div class="card card-outline card-warning">

                    <div class="card-header">
                        <h3 class="card-title">
                            Top Categorías
                        </h3>
                    </div>

                    <div class="card-body">

                        <canvas id="donutChart"
                                style="height:250px">
                        </canvas>

                    </div>

                </div>

            </div>

            <!-- DERECHA -->
            <div class="col-md-6">

                <div class="card card-outline card-success">

                    <div class="card-header">

                        <h3 class="card-title">
                            Evolución Ingresos vs Gastos
                        </h3>

                    </div>

                    <div class="card-body">

                        <canvas id="lineChart"
                                style="height:550px">
                        </canvas>

                    </div>

                </div>

            </div>

        </div>

    </div>

</section>

<!-- LIBRERÍAS -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

let miBarChart = null;
let miDonutChart = null;
let miLineChart = null;

// =========================
// INICIO
// =========================

document.addEventListener('DOMContentLoaded', () => {

    document.getElementById('fPeriodo')
        .addEventListener('change', toggleFechas);

    loadReports();
});

// =========================
// MOSTRAR FECHAS
// =========================

function toggleFechas(){

    let personalizado =
        document.getElementById('fPeriodo').value
        === 'personalizado';

    document.querySelectorAll(
        '.fechas-personalizadas'
    ).forEach(div => {

        div.style.display =
            personalizado
            ? 'block'
            : 'none';
    });
}

// =========================
// REPORTES
// =========================

function loadReports(e){

    if(e) e.preventDefault();

    let url =
        '/sis-financiero/api/reportes_data.php?';

    url += 'periodo='
        + document.getElementById('fPeriodo').value;

    url += '&categoria_id='
        + document.getElementById('fCat').value;

    // PERSONALIZADO

    if(
        document.getElementById('fPeriodo').value
        === 'personalizado'
    ){

        url += '&fecha_inicio='
            + document.getElementById('fecha_inicio').value;

        url += '&fecha_fin='
            + document.getElementById('fecha_fin').value;
    }

    // ADMIN

    let fUser =
        document.getElementById('fUserId');

    if(fUser && fUser.value){

        url += '&user_id=' + fUser.value;
    }

    fetch(url)

    .then(r => r.json())

    .then(data => {

        console.log(data);

        // KPIs

        document.getElementById('kpi_ingresos')
            .innerText =
            'Bs ' + data.resumen.ingresos;

        document.getElementById('kpi_gastos')
            .innerText =
            'Bs ' + data.resumen.gastos;

        document.getElementById('kpi_ahorro')
            .innerText =
            'Bs ' + data.kpi.ahorro;

        document.getElementById('kpi_gastos_altos')
            .innerText =
            'Bs ' + data.kpi.gastos_excesivos;

        document.getElementById('kpi_balance')
            .innerText =
            'Bs ' + data.kpi.balance;

        document.getElementById('kpi_emocion')
            .innerText =
            data.kpi.emocion;

        // INSIGHTS

        let html = '';

        data.insights.forEach(ins => {

            html += `
            <div class="col-md-12">

                <div class="alert alert-light border">

                    <i class="${ins.icon} ${ins.color}"></i>

                    ${ins.msg}

                </div>

            </div>
            `;
        });

        document.getElementById(
            'insights-container'
        ).innerHTML = html;

        // DESTRUIR

        if(miBarChart) miBarChart.destroy();

        if(miDonutChart) miDonutChart.destroy();

        if(miLineChart) miLineChart.destroy();

        // =========================
        // BARRAS
        // =========================

        miBarChart = new Chart(

            document.getElementById('barChart'),

            {
                type: 'bar',

                data: {

                    labels: ['Periodo'],

                    datasets: [

                        {
                            label: 'Ingresos',

                            backgroundColor: '#17a2b8',

                            data: [
                                data.resumen.ingresos
                            ]
                        },

                        {
                            label: 'Gastos',

                            backgroundColor: '#ffc107',

                            data: [
                                data.resumen.gastos
                            ]
                        }
                    ]
                }
            }
        );

        // =========================
        // DONUT
        // =========================

        let dLabels = [];
        let dData = [];
        let dColors = [];

        data.graficos.top_cats.forEach(cat => {

            dLabels.push(cat.nombre);

            dData.push(cat.total);

            dColors.push(cat.color_hex);
        });

        miDonutChart = new Chart(

            document.getElementById('donutChart'),

            {
                type: 'doughnut',

                data: {

                    labels: dLabels,

                    datasets: [

                        {
                            data: dData,

                            backgroundColor: dColors
                        }
                    ]
                }
            }
        );

        // =========================
        // LINEA
        // =========================

        let lLabels = [];
        let lIngresos = [];
        let lGastos = [];

        data.graficos.timeline.forEach(item => {

            lLabels.push(item.d);

            lIngresos.push(item.ind);

            lGastos.push(item.outd);
        });

        miLineChart = new Chart(

            document.getElementById('lineChart'),

            {
                type: 'line',

                data: {

                    labels: lLabels,

                    datasets: [

                        {
                            label: 'Ingresos',

                            borderColor: '#28a745',

                            backgroundColor: 'transparent',

                            data: lIngresos
                        },

                        {
                            label: 'Gastos',

                            borderColor: '#dc3545',

                            backgroundColor: 'transparent',

                            data: lGastos
                        }
                    ]
                }
            }
        );

    })

    .catch(error => {

        console.error(error);

        alert('Error cargando reportes');
    });
}

</script>

<?php require_once '../admin/layout_footer.php'; ?>