<?php
require_once '../admin/layout_header.php';
?>

<div class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1 class="m-0">Mis Ingresos</h1>
      </div>
      <div class="col-sm-6 text-right">
        <a href="/sis-financiero/api/export.php?module=ingresos&format=pdf" target="_blank" class="btn btn-outline-danger mr-1" title="Descargar como PDF"><i class="fas fa-file-pdf"></i> PDF</a>
        <a href="/sis-financiero/api/export.php?module=ingresos&format=excel" target="_blank" class="btn btn-outline-success mr-3" title="Descargar como Excel"><i class="fas fa-file-excel"></i> Excel</a>
        <button class="btn btn-outline-secondary mr-2" onclick="window.print()"><i class="fas fa-print"></i> Imprimir Data</button>
        <button class="btn btn-success" data-toggle="modal" data-target="#modalAdd" onclick="prepareAdd()"><i class="fas fa-plus"></i> Registrar Ingreso</button>
      </div>
    </div>
  </div>
</div>

<section class="content">
  <div class="container-fluid">
    <!-- Filtros -->
    <div class="card card-outline card-success mb-3">
      <div class="card-body py-2">
        <form id="filterForm" class="row align-items-end" onsubmit="applyFilters(event)">
          <div class="col-sm-2">
            <label>Desde</label>
            <input type="date" id="filterStart" class="form-control" value="<?php echo date('Y-m-01'); ?>">
          </div>
          <div class="col-sm-2">
            <label>Hasta</label>
            <input type="date" id="filterEnd" class="form-control" value="<?php echo date('Y-m-t'); ?>">
          </div>
          <div class="col-sm-3">
            <label>Categoría</label>
            <select id="filterCat" class="form-control">
              <option value="">Todas</option>
            </select>
          </div>
          <div class="col-sm-3">
            <label>Descripción</label>
            <input type="text" id="filterDesc" class="form-control" placeholder="Buscar...">
          </div>
          <div class="col-sm-2">
            <button type="submit" class="btn btn-success w-100"><i class="fas fa-filter"></i> Filtrar</button>
          </div>
        </form>
      </div>
    </div>

    <div class="card card-outline card-success">
      <div class="card-body p-0">
        <table class="table table-striped table-hover mt-0">
          <thead>
            <tr>
              <th>Fecha</th>
              <th>Descripción</th>
              <th>Tipo</th>
              <th>Cat / Sub</th>
              <th>Monto</th>
              <th class="text-right">Acciones</th>
            </tr>
          </thead>
          <tbody id="dataTableBody">
            <tr><td colspan="6" class="text-center">Cargando...</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</section>

<!-- Modal Add/Edit -->
<div class="modal fade" id="modalAdd" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title" id="modalTitle">Registrar Ingreso</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <form id="formAdd" onsubmit="saveData(event)">
        <input type="hidden" id="iId" value="">
        <input type="hidden" id="iCmd" value="add">
        <div class="modal-body">

          <div class="form-group">
            <label>Monto ($)</label>
            <input type="number" step="0.01" id="iMonto" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Descripción</label>
            <input type="text" id="iDesc" class="form-control" required>
          </div>
          <div class="form-group">
            <label>Fecha</label>
            <input type="date" id="iFecha" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
          </div>
          <div class="form-group">
            <label>Frecuencia de Ingreso <small>(Módulo AI)</small></label>
            <select id="iTipoFrec" class="form-control">
              <option value="auto">🤖 Clasificación Auto-Inteligente</option>
              <option value="fijo">Fijo (Ej. Salario, Renta)</option>
              <option value="variable">Variable (Ej. Bono, Venta)</option>
            </select>
            <small class="text-muted">Si eliges IA, detectaremos patrones históricos parecidos para fijarlo.</small>
          </div>
          <div class="form-group">
            <label>Categoría</label>
            <select id="iCat" class="form-control" onchange="loadSubs()" required>
              <option value="">Seleccione Categoría...</option>
            </select>
          </div>
          <div class="form-group">
            <label>Subcategoría</label>
            <select id="iSub" class="form-control" required>
              <option value="">Seleccione Subcategoría...</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success" id="btnSave">Guardar Ingreso</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
let allCategorias = [];

function loadCategorias() {
    return fetch('/sis-financiero/api/categorias.php?action=list')
    .then(r => r.json())
    .then(data => {
        allCategorias = data;
        let html = '<option value="">Seleccione Categoría...</option>';
        data.filter(c => c.tipo === 'ingreso').forEach(c => {
            html += `<option value="${c.id}">${c.nombre}</option>`;
        });
        document.getElementById('iCat').innerHTML = html;
        
        let htmlFilter = '<option value="">Todas</option>';
        data.filter(c => c.tipo === 'ingreso').forEach(c => {
            htmlFilter += `<option value="${c.id}">${c.nombre}</option>`;
        });
        document.getElementById('filterCat').innerHTML = htmlFilter;
    });
}

function loadSubs(selectedSub = null) {
    const catId = document.getElementById('iCat').value;
    const subSel = document.getElementById('iSub');
    subSel.innerHTML = '<option value="">Seleccione Subcategoría...</option>';
    if(!catId) return;

    fetch('/sis-financiero/api/categorias.php?action=list_subs&categoria_id=' + catId)
    .then(r => r.json())
    .then(data => {
        data.forEach(s => {
            subSel.innerHTML += `<option value="${s.id}">${s.nombre}</option>`;
        });
        if(selectedSub) subSel.value = selectedSub;
    });
}

function applyFilters(e) {
    if(e) e.preventDefault();
    renderTable();
}

function renderTable() {
    const start = document.getElementById('filterStart').value;
    const end = document.getElementById('filterEnd').value;
    const cat = document.getElementById('filterCat').value;
    const desc = encodeURIComponent(document.getElementById('filterDesc').value);
    
    fetch(`/sis-financiero/api/ingresos.php?action=list&start=${start}&end=${end}&cat=${cat}&desc=${desc}`)
    .then(r => r.json())
    .then(data => {
        let html = '';
        if(data.length === 0) {
            html = `<tr><td colspan="6" class="text-center">No hay ingresos registrados en este rango.</td></tr>`;
        } else {
            data.forEach(i => {
                let badgeType = i.tipo_frecuencia === 'fijo' ? 'badge-primary' : 'badge-info';
                html += `
                <tr>
                  <td>${i.fecha}</td>
                  <td>${i.descripcion} ${i.admin_user_tag ? `<br><small class="text-muted"><i class="fas fa-user"></i> ${i.admin_user_tag}</small>` : ''}</td>
                  <td><span class="badge ${badgeType}">${i.tipo_frecuencia ? i.tipo_frecuencia.toUpperCase() : 'VARIABLE'}</span></td>
                  <td>${i.categoria_nombre} <br><small>${i.subcategoria_nombre}</small></td>
                  <td class="text-success font-weight-bold">$${parseFloat(i.monto).toFixed(2)}</td>
                  <td class="text-right">
                    <button class="btn btn-sm btn-outline-primary" onclick='editData(${JSON.stringify(i)})'><i class="fas fa-edit"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="deleteData(${i.id})"><i class="fas fa-trash"></i></button>
                  </td>
                </tr>`;
            });
        }
        document.getElementById('dataTableBody').innerHTML = html;
    });
}

function prepareAdd() {
    document.getElementById('formAdd').reset();
    document.getElementById('iId').value = '';
    document.getElementById('iCmd').value = 'add';
    document.getElementById('modalTitle').innerText = 'Registrar Ingreso';
    document.getElementById('iFecha').value = new Date().toISOString().split('T')[0];
    document.getElementById('iSub').innerHTML = '<option value="">Seleccione Subcategoría...</option>';
}

function editData(item) {
    document.getElementById('iId').value = item.id;
    document.getElementById('iCmd').value = 'edit';
    document.getElementById('modalTitle').innerText = 'Editar Ingreso';
    
    document.getElementById('iMonto').value = item.monto;
    document.getElementById('iDesc').value = item.descripcion;
    document.getElementById('iFecha').value = item.fecha;
    document.getElementById('iTipoFrec').value = item.tipo_frecuencia || 'variable';
    
    document.getElementById('iCat').value = item.categoria_id;
    loadSubs(item.subcategoria_id);
    
    $('#modalAdd').modal('show');
}

function saveData(e) {
    e.preventDefault();
    const payload = {
        cmd: document.getElementById('iCmd').value,
        id: document.getElementById('iId').value,
        monto: document.getElementById('iMonto').value,
        descripcion: document.getElementById('iDesc').value,
        fecha: document.getElementById('iFecha').value,
        subcategoria_id: document.getElementById('iSub').value,
        tipo_frecuencia: document.getElementById('iTipoFrec').value
    };

    fetch('/sis-financiero/api/ingresos.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
    })
    .then(r => r.json())
    .then(res => {
        if(res.success) {
            $('#modalAdd').modal('hide');
            window.systemNotify('success', 'Ingreso', 'El monto fue registrado con éxito en tu cartera.');
            if (res.ia_msg) setTimeout(() => toastr.info(`🤖 ${res.ia_msg}`, 'Insight IA'), 800);
            renderTable();
        } else alert("Error: " + res.error);
    });
}

function deleteData(id) {
    if(confirm('¿Seguro que deseas anular este ingreso?')) {
        fetch('/sis-financiero/api/ingresos.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({cmd: 'delete', id: id})
        })
        .then(() => {
            window.systemNotify('error', 'Registro Eliminado', 'Se ha borrado el ingreso con éxito.');
            renderTable();
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    loadCategorias().then(() => renderTable());
});
</script>

<?php require_once '../admin/layout_footer.php'; ?>
