// assets/js/app.js
// Main application JS file

$(function() {
    // Inicializar tooltips globales
    $('[data-toggle="tooltip"]').tooltip();

    // Lógica del Sistema de Alertas Inteligentes
    function fetchAlerts() {
        $.ajax({
            url: '/sis-financiero/api/alertas.php',
            method: 'GET',
            dataType: 'json',
            success: function(data) {
                // Actualizar contador del badge
                const countBadge = $('#alerts-badge');
                if(countBadge.length) {
                    countBadge.text(data.count);
                    if(data.count > 0 && data.alertas.some(a => a.tipo === 'danger' || a.tipo === 'warning')) {
                        countBadge.removeClass('badge-warning').addClass('badge-danger');
                    } else {
                        countBadge.removeClass('badge-danger').addClass('badge-warning');
                    }
                }
                
                // Construir el HTML de los items (Dropdown menu)
                const dropdownArea = $('#alerts-dropdown-area');
                if(dropdownArea.length) {
                    let html = `<span class="dropdown-item dropdown-header">${data.count} Notificaciones / Alertas</span>`;
                    html += `<div class="dropdown-divider"></div>`;
                    
                    if (data.count === 0) {
                        html += `<a href="#" class="dropdown-item text-muted text-center"><i class="fas fa-check-circle"></i> Todo está en orden</a>`;
                    } else {
                        data.alertas.forEach(alerta => {
                            // Convertimos el tipo (danger, warning, success, info) en color del texto bootstrap
                            html += `
                            <a href="#" class="dropdown-item text-sm text-wrap">
                                <i class="${alerta.icono} mr-2"></i> ${alerta.mensaje}
                            </a>
                            <div class="dropdown-divider"></div>`;
                        });
                    }
                    
                    html += `<a href="#" class="dropdown-item dropdown-footer">Ver todas las métricas en Reportes</a>`;
                    dropdownArea.html(html);
                }
            },
            error: function(err) {
                console.error("Error cargando alertas inteligentes", err);
            }
        });
    }

    // Ejecutar si existen los contenedores en el Navbar
    if($('#alerts-badge').length && $('#alerts-dropdown-area').length) {
        fetchAlerts();
        // Auto-actualizar cada 1 minuto
        setInterval(fetchAlerts, 60000);
    }
});
