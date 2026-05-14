<?php
require_once '../admin/layout_header.php';
?>

<div class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
<div class="col-sm-6">
  <h1 class="m-0">Presupuestos Mensuales</h1>
</div>

<div class="col-sm-6 text-right mb-2">

    <select id="filterMonth" class="form-control d-inline-block" style="width:140px;">
        <?php
        $meses = [
            1=>'Enero',2=>'Febrero',3=>'Marzo',4=>'Abril',
            5=>'Mayo',6=>'Junio',7=>'Julio',8=>'Agosto',
            9=>'Septiembre',10=>'Octubre',11=>'Noviembre',12=>'Diciembre'
        ];

        foreach($meses as $num => $nombre):
        ?>
            <option value="<?php echo $num; ?>"
                <?php echo date('n') == $num ? 'selected' : ''; ?>>
                <?php echo $nombre; ?>
            </option>
        <?php endforeach; ?>
    </select>

    <select id="filterYear" class="form-control d-inline-block ml-2" style="width:120px;">
        <?php for($y = 2024; $y <= 2035; $y++): ?>
            <option value="<?php echo $y; ?>"
                <?php echo date('Y') == $y ? 'selected' : ''; ?>>
                <?php echo $y; ?>
            </option>
        <?php endfor; ?>
    </select>

</div>
      <div class="col-sm-6 text-right">
        <a href="/sis-financiero/api/export.php?module=presupuestos&format=pdf" target="_blank" class="btn btn-outline-danger mr-1" title="Descargar como PDF"><i class="fas fa-file-pdf"></i> PDF</a>
        <a href="/sis-financiero/api/export.php?module=presupuestos&format=excel" target="_blank" class="btn btn-outline-success mr-3" title="Descargar como Excel"><i class="fas fa-file-excel"></i> Excel</a>
        <button class="btn btn-outline-secondary mr-2" onclick="window.print()"><i class="fas fa-print"></i> Imprimir Data</button>
        <button class="btn btn-purple" onclick="prepareAdd()"><i class="fas fa-plus"></i> Fijar Presupuesto</button>
      </div>
    </div>
  </div>
</div>

<section class="content">
  <div class="container-fluid">
    
    <!-- Presupuesto Global Top -->
    <div id="globalBudgetContainer">
      <div class="text-center mt-3"><i class="fas fa-spinner fa-spin"></i> Cargando métricas generales...</div>
    </div>

    <!-- Lista de Presupuestos por Categoría -->
    <h5 class="mt-4 mb-3 border-bottom pb-2">Presupuestos por Categoría</h5>
    <div id="budgetsContainer">
      <!-- Se carga via AJAX -->
    </div>

  </div>
</section>

<!-- Modal Add/Edit -->
<div class="modal fade" id="modalAddPpto" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header bg-purple-custom text-white">
        <h5 class="modal-title" id="modalTitle">Fijar Presupuesto</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <form id="formPpto" onsubmit="savePpto(event)">
        <div class="modal-body">
          <div class="form-group">
            <label>Categoría</label>
            <select id="pCat" class="form-control" required>
              <option value="">Seleccione Categoría...</option>
            </select>
          </div>
          <div class="form-group">
            <label>Límite Mensual ($)</label>
            <input type="number" step="0.01" id="pMonto" class="form-control" required>
            <small class="text-muted">Si asignas una categoría ya presupuestada, el valor se reemplazará.</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-purple">Guardar Meta</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
function loadCategoriasForBudget() {
    return fetch('/sis-financiero/api/categorias.php?action=list')
    .then(r => r.json())
    .then(data => {
        let html = '<option value="">Seleccione Categoría...</option>';
        data.filter(c => c.tipo === 'gasto').forEach(c => {
            html += `<option value="${c.id}">${c.nombre}</option>`;
        });
        document.getElementById('pCat').innerHTML = html;
    });
}

function getBarColor(porcentaje) {
    if (porcentaje >= 100) return 'bg-danger';  // ❌ Rojo
    if (porcentaje >= 80) return 'bg-warning';  // ⚠ Amarillo
    return 'bg-success';                        // ✔ Verde
}

function renderBudgets() {

    const mes = document.getElementById('filterMonth').value;
    const anio = document.getElementById('filterYear').value;

    fetch(`/sis-financiero/api/presupuesto.php?action=list&mes=${mes}&anio=${anio}`)
    .then(r => r.json())
    .then(data => {
        // Render Global
        const glob = data.global;
        let globalBarColor = getBarColor(glob.porcentaje);
        
        let globalHtml = `
        <div class="info-box bg-light border">
          <span class="info-box-icon ${globalBarColor} text-white"><i class="fas fa-wallet"></i></span>
          <div class="info-box-content">
            <span class="info-box-text font-weight-bold text-uppercase">Presupuesto Mensual Global</span>
            <span class="info-box-number mb-1">Gastado: $${glob.gastado.toFixed(2)} <span class="text-muted font-weight-normal ml-2">/ Límite Máximo: $${glob.limite.toFixed(2)}</span></span>
            <div class="progress">
              <div class="progress-bar ${globalBarColor}" style="width: ${glob.porcentaje}%"></div>
            </div>
            <span class="progress-description">
              ${glob.porcentaje.toFixed(1)}% Consumido del total establecido.
            </span>
          </div>
        </div>`;
        document.getElementById('globalBudgetContainer').innerHTML = globalHtml;


        // Render Cats
        let html = '<div class="row">';
        if(data.items.length === 0) {
            html = `<div class="col-12 text-center mt-4">Aún no has fijado ningún límite por categoría este mes.</div>`;
        } else {
            data.items.forEach(p => {
                let barColor = getBarColor(p.porcentaje);
                
                let icon = '<i class="fas fa-check-circle text-success"></i>';
                if (p.porcentaje >= 100) icon = '<i class="fas fa-times-circle text-danger"></i>';
                else if (p.porcentaje >= 80) icon = '<i class="fas fa-exclamation-triangle text-warning"></i>';

                html += `
                <div class="col-md-6 col-lg-4">
                  <div class="card card-outline" style="border-top-color: ${p.color}">
                    <div class="card-header">
                      <h3 class="card-title font-weight-bold">${icon} ${p.categoria} ${p.admin_user_tag ? `<small class="text-muted ml-2"><i class="fas fa-user"></i> ${p.admin_user_tag}</small>` : ''}</h3>
                      <div class="card-tools">
                        <button type="button" class="btn btn-tool text-primary" onclick='prepareEdit(${JSON.stringify(p)})'><i class="fas fa-edit"></i></button>
                        <button type="button" class="btn btn-tool text-danger" onclick="deletePpto(${p.id})"><i class="fas fa-trash"></i></button>
                      </div>
                    </div>
                    <div class="card-body">
                      <div class="d-flex justify-content-between mb-2">
                        <span>Gastos Reales: $${p.gastado.toFixed(2)}</span>
                        <span class="text-muted">Límite: $${p.limite.toFixed(2)}</span>
                      </div>
                      <div class="progress progress-sm">
                        <div class="progress-bar ${barColor}" style="width: ${Math.min(p.porcentaje, 100)}%"></div>
                      </div>
                     <div class="text-right mt-1 text-sm font-weight-bold">
    ${p.porcentaje.toFixed(1)}%
</div>

${p.porcentaje >= 100 
    ? `
    <div class="text-danger font-weight-bold mt-2">
        <i class="fas fa-exclamation-triangle"></i>
        Presupuesto excedido
    </div>
    `
    : ''
}
                    </div>
                  </div>
                </div>`;
            });
        }
        html += '</div>';
        document.getElementById('budgetsContainer').innerHTML = html;
    });
}

function prepareAdd() {
    document.getElementById('formPpto').reset();
    document.getElementById('modalTitle').innerText = 'Fijar Presupuesto';
    $('#modalAddPpto').modal('show');
}

function prepareEdit(p) {
    document.getElementById('modalTitle').innerText = 'Editar Presupuesto';
    document.getElementById('pCat').value = p.categoria_id;
    document.getElementById('pMonto').value = p.limite;
    $('#modalAddPpto').modal('show');
}

function savePpto(e) {
    e.preventDefault();
    const payload = {
        cmd: 'add',
        categoria_id: document.getElementById('pCat').value,
        monto: document.getElementById('pMonto').value
    };

    fetch('/sis-financiero/api/presupuesto.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            $('#modalAddPpto').modal('hide');
            renderBudgets();
        } else alert("Error: " + res.error);
    });
}

function deletePpto(id) {
    if(confirm('¿Seguro que deseas eliminar este presupuesto específico?')) {
        fetch('/sis-financiero/api/presupuesto.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({cmd: 'delete', id: id})
        })
        .then(() => renderBudgets());
    }
}

document.addEventListener('DOMContentLoaded', () => {
    loadCategoriasForBudget().then(() => renderBudgets());
});
document.getElementById('filterMonth').addEventListener('change', renderBudgets);
document.getElementById('filterYear').addEventListener('change', renderBudgets);
</script>

<?php require_once '../admin/layout_footer.php'; ?>
