<?php
require_once '../admin/layout_header.php';

if ($_SESSION['role'] !== 'admin') {
    echo "<script>window.location.href='/sis-financiero/dashboard.php';</script>";
    exit;
}
?>

<div class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1 class="m-0">Gestión de Usuarios</h1>
      </div>
      <div class="col-sm-6 text-right">
        <a href="/sis-financiero/api/export.php?module=usuarios&format=pdf" target="_blank" class="btn btn-outline-danger mr-1">
          <i class="fas fa-file-pdf"></i> PDF
        </a>
        <a href="/sis-financiero/api/export.php?module=usuarios&format=excel" target="_blank" class="btn btn-outline-success">
          <i class="fas fa-file-excel"></i> Excel
        </a>
      </div>
    </div>
  </div>
</div>

<section class="content">
  <div class="container-fluid">

    <div class="card card-outline card-primary">
      <div class="card-header">
        <h3 class="card-title">Usuarios Registrados</h3>
      </div>

      <div class="card-body p-0">
        <table class="table table-striped">
          <thead>
            <tr>
              <th>Nombre</th>
              <th>Email</th>
              <th>Rol</th>
              <th>Estado</th>
              <th>Fecha</th>
              <th class="text-right">Acciones</th>
            </tr>
          </thead>

          <tbody id="userTableBody">
            <tr><td colspan="6" class="text-center">Cargando usuarios...</td></tr>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</section>

<!-- 🔐 MODAL PASSWORD -->
<div id="passModal" class="modal" tabindex="-1" style="display:none;">
  <div class="modal-dialog">
    <div class="modal-content p-3">
      <h5>Cambiar contraseña</h5>

      <input type="hidden" id="user_id">
      <input type="password" id="new_password" class="form-control" placeholder="Nueva contraseña">

      <br>

      <button class="btn btn-primary" onclick="savePassword()">Guardar</button>
      <button class="btn btn-secondary" onclick="closeModal()">Cerrar</button>
    </div>
  </div>
</div>

<script>

let currentUser = null;

/* =========================
   LISTAR USUARIOS
========================= */
function renderUsers() {
    fetch('/sis-financiero/api/usuarios.php?action=list')
    .then(r => r.json())
    .then(data => {

        let html = '';

        if (data.length === 0) {
            html = `<tr><td colspan="6" class="text-center">No hay usuarios</td></tr>`;
        } else {

            data.forEach(u => {

                let badgeClass = 'badge-success';
                if (u.estado === 'INACTIVO') badgeClass = 'badge-secondary';
                if (u.estado === 'PENDIENTE') badgeClass = 'badge-warning';
                if (u.estado === 'RECHAZADO') badgeClass = 'badge-danger';

                let actions = '';

                /* =========================
                   ACCIONES PENDIENTES
                ========================= */
                if (u.estado === 'PENDIENTE') {
                    actions += `
                        <button class="btn btn-success btn-sm" onclick="updateUser(${u.id}, 'approve')">
                            ✔ Aprobar
                        </button>
                        <button class="btn btn-danger btn-sm" onclick="updateUser(${u.id}, 'reject')">
                            ✖ Rechazar
                        </button>
                    `;
                }

                /* =========================
                   ACCIONES GENERALES
                ========================= */
                actions += `
                    <button class="btn btn-warning btn-sm" onclick="updateUser(${u.id}, 'toggle')">
                        🔄 Activar/Desactivar
                    </button>

                    <button class="btn btn-info btn-sm" onclick="openPass(${u.id})">
                        🔐 Password
                    </button>

                    <button class="btn btn-danger btn-sm" onclick="updateUser(${u.id}, 'delete')">
                        🗑 Eliminar
                    </button>
                `;

                html += `
                <tr>
                    <td>${u.nombre}</td>
                    <td>${u.email}</td>
                    <td>${u.rol.toUpperCase()}</td>
                    <td><span class="badge ${badgeClass}">${u.estado}</span></td>
                    <td>${u.created_at}</td>
                    <td class="text-right">${actions}</td>
                </tr>
                `;
            });
        }

        document.getElementById('userTableBody').innerHTML = html;
    });
}

/* =========================
   ACCIONES API
========================= */
function updateUser(id, cmd) {

    if (!confirm('¿Confirmar acción?')) return;

    fetch('/sis-financiero/api/usuarios.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({id, cmd})
    })
    .then(r => r.json())
    .then(res => {
        renderUsers();
    });
}

/* =========================
   PASSWORD MODAL
========================= */
function openPass(id) {
    currentUser = id;
    document.getElementById('passModal').style.display = 'block';
}

function closeModal() {
    document.getElementById('passModal').style.display = 'none';
}

function savePassword() {

    let pass = document.getElementById('new_password').value;

    fetch('/sis-financiero/api/usuarios.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
            id: currentUser,
            cmd: 'password',
            password: pass
        })
    })
    .then(r => r.json())
    .then(res => {
        alert('Contraseña actualizada');
        closeModal();
    });
}

/* =========================
   INIT
========================= */
document.addEventListener('DOMContentLoaded', renderUsers);

</script>

<?php require_once '../admin/layout_footer.php'; ?>