</div>
    </main>

    <!-- Preline UI JS -->
    <script src="https://preline.co/assets/js/main.min.js"></script>
    
    <!-- FullCalendar JS -->
    <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js'></script>
    
    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Mobile menu toggle
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuButton = document.getElementById('mobile-menu-button');
            const sidebar = document.getElementById('sidebar');
            const sidebarOverlay = document.getElementById('sidebar-overlay');
            
            if (mobileMenuButton && sidebar && sidebarOverlay) {
                mobileMenuButton.addEventListener('click', function() {
                    sidebar.classList.toggle('-translate-x-full');
                    sidebarOverlay.classList.toggle('hidden');
                });
                
                sidebarOverlay.addEventListener('click', function() {
                    sidebar.classList.add('-translate-x-full');
                    sidebarOverlay.classList.add('hidden');
                });
            }
            
            // Auto-hide alerts after 5 seconds
            const alerts = document.querySelectorAll('.bg-green-50, .bg-red-50');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.transition = 'opacity 0.5s ease-out';
                    alert.style.opacity = '0';
                    setTimeout(() => {
                        alert.remove();
                    }, 500);
                }, 5000);
            });
        });
        
        // Utility functions
        function formatCurrency(value) {
            return new Intl.NumberFormat('pt-BR', {
                style: 'currency',
                currency: 'BRL'
            }).format(value);
        }
        
        function formatDate(dateString) {
            return new Date(dateString).toLocaleDateString('pt-BR');
        }
        
        function showConfirmDialog(message, callback) {
            if (confirm(message)) {
                callback();
            }
        }
        
        // AJAX helper
        function makeRequest(url, options = {}) {
            const defaultOptions = {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            };
            
            return fetch(url, { ...defaultOptions, ...options })
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .catch(error => {
                    console.error('Request failed:', error);
                    throw error;
                });
        }
        
        // Status badge helper
        function getStatusBadge(status) {
            const badges = {
                'pending': '<span class="status-badge status-pending"><i class="fas fa-clock mr-1"></i>Pendente</span>',
                'paid': '<span class="status-badge status-paid"><i class="fas fa-check mr-1"></i>Pago</span>',
                'overdue': '<span class="status-badge status-overdue"><i class="fas fa-exclamation-triangle mr-1"></i>Atrasado</span>',
                'cancelled': '<span class="status-badge status-cancelled"><i class="fas fa-times mr-1"></i>Cancelado</span>'
            };
            return badges[status] || status;
        }
        
        // Quick actions
        function markAsPaid(accountId) {
            showConfirmDialog('Marcar esta conta como paga?', function() {
                makeRequest('?page=accounts&action=mark_paid', {
                    method: 'POST',
                    body: JSON.stringify({ id: accountId })
                })
                .then(response => {
                    if (response.success) {
                        location.reload();
                    } else {
                        alert('Erro ao marcar conta como paga: ' + response.message);
                    }
                })
                .catch(error => {
                    alert('Erro ao processar solicitação');
                });
            });
        }
        
        function deleteAccount(accountId) {
            // Verificar se é conta recorrente para mostrar mensagem apropriada
            const isRecurring = <?= json_encode($account['is_recurring'] ?? false) ?>;
            const hasParent = <?= json_encode(!empty($account['parent_id'])) ?>;
            
            let message = 'Tem certeza que deseja excluir esta conta?';
            if (isRecurring || hasParent) {
                message += '\n\nATENÇÃO: TODAS AS INSTÂNCIAS RECORRENTES SERÃO EXCLUÍDAS!';
            }
            
            showConfirmDialog(message, function() {
                // Usar deleteRecurring para contas recorrentes ou instâncias
                const action = (isRecurring || hasParent) ? 'deleteRecurring' : 'delete';
                
                if (action === 'deleteRecurring') {
                    // Para contas recorrentes, usar GET redirect
                    window.location.href = '?page=accounts&action=deleteRecurring&id=' + accountId;
                } else {
                    // Para contas normais, usar POST
                    makeRequest('?page=accounts&action=delete', {
                        method: 'POST',
                        body: JSON.stringify({ id: accountId })
                    })
                    .then(response => {
                        if (response.success) {
                            location.reload();
                        } else {
                            alert('Erro ao excluir conta: ' + response.message);
                        }
                    })
                    .catch(error => {
                        alert('Erro ao processar solicitação');
                    });
                }
            });
        }
        
        // Form validation
        function validateForm(formId) {
            const form = document.getElementById(formId);
            if (!form) return false;
            
            const requiredFields = form.querySelectorAll('[required]');
            let isValid = true;
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('border-red-500');
                    isValid = false;
                } else {
                    field.classList.remove('border-red-500');
                }
            });
            
            return isValid;
        }
        
        // Date utilities
        function addDays(date, days) {
            const result = new Date(date);
            result.setDate(result.getDate() + days);
            return result;
        }
        
        function isWeekend(date) {
            const day = date.getDay();
            return day === 0 || day === 6; // Sunday or Saturday
        }
        
        function getNextBusinessDay(date) {
            let nextDay = new Date(date);
            while (isWeekend(nextDay)) {
                nextDay = addDays(nextDay, 1);
            }
            return nextDay;
        }
    </script>
    
    <!-- Page-specific scripts -->
    <?php if (isset($pageScripts)): ?>
        <?= $pageScripts ?>
    <?php endif; ?>
</body>
</html>