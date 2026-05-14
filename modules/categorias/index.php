<?php
require_once '../admin/layout_header.php';
?>

<!-- LIBRERÍA PDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<style>
@media print {

    .btn,
    .modal,
    .content-header {
        display: none !important;
    }

    body {
        background: white !important;
    }

    table {
        width: 100%;
    }

    .card {
        border: none !important;
        box-shadow: none !important;
    }
}
</style>

<div class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">

      <div class="col-sm-6">
        <h1 class="m-0">Mis Categorías</h1>
      </div>

      <div class="col-sm-6 text-right">

        <!-- BOTÓN PDF -->
        <button class="btn btn-danger" onclick="downloadPDF()">
          <i class="fas fa-file-pdf"></i> PDF
        </button>

        <!-- BOTÓN IMPRIMIR -->
        <button class="btn btn-secondary" onclick="printTable()">
          <i class="fas fa-print"></i> Imprimir
        </button>

        <!-- BOTÓN NUEVA -->
        <button class="btn btn-primary" data-toggle="modal" data-target="#modalAddCat">
          <i class="fas fa-plus"></i> Nueva Categoría
        </button>

      </div>

    </div>
  </div>
</div>

<section class="content">
  <div class="container-fluid">

    <div class="card card-outline card-primary" id="areaPDF">

      <div class="card-header">
        <h3 class="card-title">
          <i class="fas fa-list"></i> Reporte de Categorías
        </h3>

        <div class="card-tools">
          <span id="fechaReporte"></span>
        </div>
      </div>

      <div class="card-body p-0">

        <table id="tablaCategorias" class="table table-striped table-hover mt-0">

          <thead class="bg-primary text-white">
            <tr>
              <th>Nombre</th>
              <th>Tipo</th>
              <th>Subcategorías Obligatorias</th>
              <th>Color</th>
              <th class="text-right">Acciones</th>
            </tr>
          </thead>

          <tbody id="catTableBody">
            <tr>
              <td colspan="5" class="text-center">
                Cargando categorías...
              </td>
            </tr>
          </tbody>

        </table>

      </div>
    </div>

  </div>
</section>

<!-- MODAL AGREGAR -->
<div class="modal fade" id="modalAddCat" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">

    <div class="modal-content">

      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Agregar Categoría</h5>

        <button type="button" class="close text-white" data-dismiss="modal">
          <span>&times;</span>
        </button>
      </div>

      <form id="formAddCat" onsubmit="saveCat(event)">

        <div class="modal-body">

          <div class="form-group">
            <label>Nombre de Categoría</label>

            <input
              type="text"
              id="catNombre"
              class="form-control"
              required
            >
          </div>

          <div class="form-group">
            <label>Tipo</label>

            <select id="catTipo" class="form-control" required>
              <option value="gasto">Gasto</option>
              <option value="ingreso">Ingreso</option>
            </select>
          </div>

          <div class="form-group">
            <label>Color Pestaña</label>

            <input
              type="color"
              id="catColor"
              class="form-control h-auto"
              value="#A7D8FF"
            >
          </div>

          <div class="form-group">
            <label>Subcategorías (Separadas por comas)*</label>

            <input
              type="text"
              id="catSubs"
              class="form-control"
              placeholder="Ej: Supermercado, Restaurante, Snack..."
              required
            >

            <small class="text-muted">
              Las subcategorías son obligatorias para el registro minucioso.
            </small>
          </div>

        </div>

        <div class="modal-footer">

          <button
            type="button"
            class="btn btn-secondary"
            data-dismiss="modal"
          >
            Cerrar
          </button>

          <button type="submit" class="btn btn-primary">
            Guardar Categoría
          </button>

        </div>

      </form>

    </div>

  </div>
</div>

<script>

function renderCategoryList() {

    fetch('/sis-financiero/api/categorias.php?action=list')

    .then(r => r.json())

    .then(data => {

        let html = '';

        if(data.length === 0) {

            html = `
            <tr>
              <td colspan="5" class="text-center">
                Aún no tienes categorías registradas.
              </td>
            </tr>`;

        } else {

            data.forEach(c => {

                const badgeClass =
                    c.tipo === 'gasto'
                    ? 'badge-danger'
                    : 'badge-success';

                html += `
                <tr>

                  <td class="font-weight-bold">
                    ${c.nombre}
                  </td>

                  <td>
                    <span class="badge ${badgeClass}">
                      ${c.tipo.toUpperCase()}
                    </span>
                  </td>

                  <td>
                    ${c.subs || '<span class="text-muted">Sin subcategorías</span>'}
                  </td>

                  <td>
                    <span
                      style="
                        display:inline-block;
                        width:20px;
                        height:20px;
                        border-radius:50%;
                        background-color:${c.color_hex};
                      ">
                    </span>
                  </td>

                  <td class="text-right">

                    <button
                      class="btn btn-sm btn-outline-danger"
                      onclick="deleteCat(${c.id})"
                    >
                      <i class="fas fa-trash"></i>
                    </button>

                  </td>

                </tr>`;
            });
        }

        document.getElementById('catTableBody').innerHTML = html;
    });
}

function saveCat(e) {

    e.preventDefault();

    const subsArray =
        document
        .getElementById('catSubs')
        .value
        .split(',')
        .map(s => s.trim())
        .filter(s => s.length > 0);

    if(subsArray.length === 0) {

        alert("Debes ingresar al menos una subcategoría separada por coma.");

        return;
    }

    const payload = {

        cmd: 'add',

        nombre:
            document.getElementById('catNombre').value,

        tipo:
            document.getElementById('catTipo').value,

        color_hex:
            document.getElementById('catColor').value,

        subcategorias: subsArray
    };

    fetch('/sis-financiero/api/categorias.php', {

        method: 'POST',

        headers: {
            'Content-Type': 'application/json'
        },

        body: JSON.stringify(payload)

    })

    .then(r => r.json())

    .then(res => {

        if(res.success) {

            $('#modalAddCat').modal('hide');

            document.getElementById('formAddCat').reset();

            renderCategoryList();

        } else {

            alert("Error: " + res.error);
        }
    });
}

function deleteCat(id) {

    if(confirm('¿Seguro que deseas eliminar esta categoría? Pasa a estado inactivo.')) {

        fetch('/sis-financiero/api/categorias.php', {

            method: 'POST',

            headers: {
                'Content-Type': 'application/json'
            },

            body: JSON.stringify({
                cmd: 'delete',
                id: id
            })

        })

        .then(r => r.json())

        .then(() => renderCategoryList());
    }
}

function printTable() {

    window.print();
}

function downloadPDF() {

    const element = document.getElementById('areaPDF');

    const options = {

        margin: 0.5,

        filename: 'categorias.pdf',

        image: {
            type: 'jpeg',
            quality: 1
        },

        html2canvas: {
            scale: 2
        },

        jsPDF: {
            unit: 'in',
            format: 'letter',
            orientation: 'portrait'
        }
    };

    html2pdf()
        .set(options)
        .from(element)
        .save();
}

document.addEventListener('DOMContentLoaded', () => {

    renderCategoryList();

    const fecha = new Date();

    document.getElementById('fechaReporte').innerHTML =
        fecha.toLocaleDateString();
});

</script>

<?php require_once '../admin/layout_footer.php'; ?>