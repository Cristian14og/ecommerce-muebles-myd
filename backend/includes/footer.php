<?php
// Footer común para páginas admin
?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- DataTables -->
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Mostrar/ocultar loading
        function showLoading() {
            document.getElementById('loading').style.display = 'block';
        }
        
        function hideLoading() {
            document.getElementById('loading').style.display = 'none';
        }
        
        // Función para mostrar notificaciones
        function showNotification(message, type = 'success') {
            const alertClass = type === 'success' ? 'alert-success' : 
                              type === 'error' ? 'alert-danger' : 
                              type === 'warning' ? 'alert-warning' : 'alert-info';
            
            const notification = `
                <div class="alert ${alertClass} alert-dismissible fade show position-fixed" 
                     style="top: 20px; right: 20px; z-index: 9999; min-width: 300px;">
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            `;
            
            document.body.insertAdjacentHTML('beforeend', notification);
            
            // Auto-eliminar después de 5 segundos
            setTimeout(() => {
                const alert = document.querySelector('.alert:last-child');
                if (alert) {
                    alert.remove();
                }
            }, 5000);
        }
        
        // Inicializar DataTables
        $(document).ready(function() {
            $('.table').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/es-MX.json'
                },
                responsive: true,
                pageLength: 10
            });
        });
        
        // Confirmar eliminación
        function confirmarEliminacion(mensaje = '¿Está seguro de eliminar este registro?') {
            return confirm(mensaje);
        }
        
        // Formatear moneda
        function formatMoney(amount) {
            return new Intl.NumberFormat('es-MX', {
                style: 'currency',
                currency: 'MXN'
            }).format(amount);
        }
        
        // AJAX helper
        function ajaxRequest(url, data, callback, method = 'POST') {
            showLoading();
            
            $.ajax({
                url: url,
                method: method,
                data: data,
                dataType: 'json',
                success: function(response) {
                    hideLoading();
                    if (callback) callback(response);
                },
                error: function(xhr, status, error) {
                    hideLoading();
                    showNotification('Error en la solicitud: ' + error, 'error');
                }
            });
        }
        
        // Auto-refresh para dashboard
        function autoRefreshDashboard() {
            if (window.location.pathname.includes('dashboard.php')) {
                setTimeout(function() {
                    location.reload();
                }, 300000); // 5 minutos
            }
        }
        
        // Inicializar auto-refresh
        $(document).ready(function() {
            autoRefreshDashboard();
        });
        
        // Manejo de errores global
        window.addEventListener('error', function(e) {
            console.error('Error global:', e.error);
            showNotification('Ha ocurrido un error inesperado', 'error');
        });
        
        // Prevenir envío de formularios duplicados
        $('form').on('submit', function() {
            $(this).find('button[type="submit"]').prop('disabled', true);
            setTimeout(() => {
                $(this).find('button[type="submit"]').prop('disabled', false);
            }, 3000);
        });
    </script>
</body>
</html>
?>