<?php
require_once '../admin/layout_header.php';
?>

<div class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1 class="m-0">Mis Gastos</h1>
      </div>

      <div class="col-sm-6 text-right">
        <a href="/sis-financiero/api/export.php?module=gastos&format=pdf"
           target="_blank"
           class="btn btn-outline-danger mr-1">
          <i class="fas fa-file-pdf"></i> PDF
        </a>

        <a href="/sis-financiero/api/export.php?module=gastos&format=excel"
           target="_blank"
           class="btn btn-outline-success mr-3">
          <i class="fas fa-file-excel"></i> Excel
        </a>

        <button class="btn btn-outline-secondary mr-2"
                onclick="window.print()">
          <i class="fas fa-print"></i> Imprimir Data
        </button>

        <button class="btn btn-danger"
                data-toggle="modal"
                data-target="#modalAdd"
                onclick="prepareAdd()">
          <i class="fas fa-minus"></i> Registrar Gasto
        </button>
      </div>
    </div>
  </div>
</div>

<section class="content">
  <div class="container-fluid">

    <!-- FILTROS -->
    <div class="card card-outline card-danger mb-3">
      <div class="card-body py-2">

        <form id="filterForm"
              class="row align-items-end"
              onsubmit="applyFilters(event)">

          <div class="col-sm-2">
            <label>Desde</label>
            <input type="date"
                   id="filterStart"
                   class="form-control"
                   value="<?php echo date('Y-m-01'); ?>">
          </div>

          <div class="col-sm-2">
            <label>Hasta</label>
            <input type="date"
                   id="filterEnd"
                   class="form-control"
                   value="<?php echo date('Y-m-t'); ?>">
          </div>

          <div class="col-sm-3">
            <label>Categoría</label>
            <select id="filterCat" class="form-control">
              <option value="">Todas</option>
            </select>
          </div>

          <div class="col-sm-3">
            <label>Descripción</label>
            <input type="text"
                   id="filterDesc"
                   class="form-control"
                   placeholder="Buscar...">
          </div>

          <div class="col-sm-2">
            <button type="submit" class="btn btn-danger w-100">
              <i class="fas fa-filter"></i> Filtrar
            </button>
          </div>

        </form>

      </div>
    </div>

    <!-- TABLA -->
    <div class="card card-outline card-danger">
      <div class="card-body p-0">

        <table class="table table-striped table-hover mt-0">
          <thead>
            <tr>
              <th>Fecha</th>
              <th>Descripción</th>
              <th>Cat / Sub</th>
              <th>Monto</th>
            </tr>
          </thead>

          <tbody id="dataTableBody">
            <tr>
              <td colspan="4" class="text-center">
                Cargando...
              </td>
            </tr>
          </tbody>
        </table>

      </div>
    </div>

  </div>
</section>

<!-- MODAL -->
<div class="modal fade" id="modalAdd" tabindex="-1" role="dialog">

  <div class="modal-dialog" role="document">

    <div class="modal-content">

      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title" id="modalTitle">
          Registrar Gasto
        </h5>

        <button type="button"
                class="close text-white"
                data-dismiss="modal">
          <span>&times;</span>
        </button>
      </div>

      <form id="formAdd" onsubmit="saveData(event)">

        <input type="hidden" id="iId" value="">
        <input type="hidden" id="iCmd" value="add">

        <div class="modal-body">

          <div class="form-group">
            <label>Monto ($)</label>

            <input type="number"
                   step="0.01"
                   id="iMonto"
                   class="form-control"
                   required>
          </div>

          <div class="form-group">
            <label>Descripción del Gasto</label>

            <input type="text"
                   id="iDesc"
                   class="form-control"
                   placeholder="Ej: Pizza Hut, Uber, Medicina..."
                   required>
          </div>

          <div class="form-group">
            <label>Fecha</label>

            <input type="date"
                   id="iFecha"
                   class="form-control"
                   value="<?php echo date('Y-m-d'); ?>"
                   required>
          </div>

          <div class="form-group">
            <label>Categoría</label>

            <select id="iCat"
                    class="form-control"
                    onchange="loadSubs()"
                    required>

              <option value="auto">
                🤖 IA: Auto-Asignar Categoría
              </option>

            </select>

            <small class="text-muted">
              La IA analizará el gasto y tu presupuesto.
            </small>
          </div>

          <div class="form-group"
               id="subcat-group"
               style="display:none;">

            <label>Subcategoría</label>

            <select id="iSub" class="form-control">
              <option value="">
                Seleccione Subcategoría...
              </option>
            </select>

          </div>

        </div>

        <div class="modal-footer">

          <button type="button"
                  class="btn btn-secondary"
                  data-dismiss="modal">
            Cancelar
          </button>

          <button type="submit"
                  class="btn btn-danger"
                  id="btnSave">
            Guardar Gasto
          </button>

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

        let htmlFilter =
            '<option value="">Todas las Categorías</option>';

        let htmlModal =
            '<option value="auto">🤖 IA: Auto-Asignar Categoría</option>';

        data
        .filter(c => c.tipo === 'gasto')
        .forEach(c => {

            let option =
                `<option value="${c.id}">
                    ${c.nombre}
                 </option>`;

            htmlFilter += option;
            htmlModal += option;
        });

        document.getElementById('filterCat').innerHTML =
            htmlFilter;

        document.getElementById('iCat').innerHTML =
            htmlModal;
    })

    .catch(err => {
        console.error(err);
    });
}

function loadSubs(selectedSub = null) {

    const catId =
        document.getElementById('iCat').value;

    const subGrp =
        document.getElementById('subcat-group');

    const subSel =
        document.getElementById('iSub');

    if(catId === 'auto') {

        subGrp.style.display = 'none';

        subSel.removeAttribute('required');

        subSel.innerHTML =
            '<option value="">Seleccione Subcategoría...</option>';

        return;
    }

    subGrp.style.display = 'block';

    subSel.setAttribute('required', 'required');

    subSel.innerHTML =
        '<option value="">Seleccione Subcategoría...</option>';

    if(!catId) return;

    fetch('/sis-financiero/api/categorias.php?action=list_subs&categoria_id=' + catId)

    .then(r => r.json())

    .then(data => {

        data.forEach(s => {

            subSel.innerHTML += `
                <option value="${s.id}">
                    ${s.nombre}
                </option>
            `;
        });

        if(selectedSub) {
            subSel.value = selectedSub;
        }
    })

    .catch(err => {
        console.error(err);
    });
}

function applyFilters(e) {

    if(e) e.preventDefault();

    renderTable();
}

function renderTable() {

    const start =
        document.getElementById('filterStart').value;

    const end =
        document.getElementById('filterEnd').value;

    const cat =
        document.getElementById('filterCat').value;

    const desc =
        encodeURIComponent(
            document.getElementById('filterDesc').value
        );

    fetch(`/sis-financiero/api/gastos.php?action=list&start=${start}&end=${end}&cat=${cat}&desc=${desc}`)

    .then(async response => {

        const text = await response.text();

        try {
            return JSON.parse(text);
        }
        catch(error) {

            console.error(text);

            throw new Error(
                'La respuesta no es JSON válido'
            );
        }
    })

    .then(data => {

        let html = '';

        if(!Array.isArray(data) || data.length === 0) {

            html = `
                <tr>
                    <td colspan="4" class="text-center">
                        No hay gastos registrados.
                    </td>
                </tr>
            `;
        }
        else {

            data.forEach(i => {

                html += `
                <tr>

                    <td>
                        ${i.fecha ?? ''}
                    </td>

                    <td>
                        ${i.descripcion ?? ''}

                        ${i.admin_user_tag ? `
                        <br>

                        <small class="text-muted">
                            <i class="fas fa-user"></i>
                            ${i.admin_user_tag}
                        </small>
                        ` : ''}
                    </td>

                    <td>
                        ${i.categoria_nombre ?? ''}

                        <br>

                        <small>
                            ${i.subcategoria_nombre ?? ''}
                        </small>
                    </td>

                    <td class="text-danger font-weight-bold">
                        -$${parseFloat(i.monto).toFixed(2)}
                    </td>

                </tr>
                `;
            });
        }

        document.getElementById('dataTableBody').innerHTML =
            html;
    })

    .catch(error => {

        console.error(error);

        document.getElementById('dataTableBody').innerHTML = `
            <tr>
                <td colspan="4"
                    class="text-center text-danger">

                    Error al cargar gastos
                </td>
            </tr>
        `;
    });
}

function prepareAdd() {

    document.getElementById('formAdd').reset();

    document.getElementById('iId').value = '';

    document.getElementById('iCmd').value = 'add';

    document.getElementById('modalTitle').innerText =
        'Registrar Gasto';

    document.getElementById('iFecha').value =
        new Date().toISOString().split('T')[0];

    document.getElementById('iCat').value = 'auto';

    loadSubs();
}

function saveData(e) {

    e.preventDefault();

    const payload = {

        cmd:
            document.getElementById('iCmd').value,

        id:
            document.getElementById('iId').value,

        monto:
            document.getElementById('iMonto').value,

        descripcion:
            document.getElementById('iDesc').value,

        fecha:
            document.getElementById('iFecha').value,

        categoria_id:
            document.getElementById('iCat').value,

        subcategoria_id:
            document.getElementById('iSub').value
    };

    fetch('/sis-financiero/api/gastos.php', {

        method: 'POST',

        headers: {
            'Content-Type': 'application/json'
        },

        body: JSON.stringify(payload)
    })

    .then(async response => {

        const text = await response.text();

        try {
            return JSON.parse(text);
        }
        catch(error) {

            console.error(text);

            throw new Error(
                'Respuesta inválida del servidor'
            );
        }
    })

    .then(res => {

        if(res.success) {

            $('#modalAdd').modal('hide');

            if(window.systemNotify) {

                window.systemNotify(
                    'warning',
                    'Gasto Registrado',
                    'Has registrado un desembolso.'
                );
            }

            if(res.ia_msg) {

                setTimeout(() => {

                    toastr.error(
                        `🚨 ${res.ia_msg}`,
                        'Alerta de Presupuesto'
                    );

                }, 800);
            }

            renderTable();
        }
        else {

            alert(
                "Error: " + (res.error || 'No se pudo guardar')
            );
        }
    })

    .catch(error => {

        console.error(error);

        alert('Error del servidor');
    });
}

document.addEventListener('DOMContentLoaded', () => {

    loadCategorias()
    .then(() => {
        renderTable();
    });

    loadSubs();
});

</script>

<?php require_once '../admin/layout_footer.php'; ?>