            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Common JavaScript Functions -->
    <script>
        // Common utility functions
        const AdminUtils = {
            // Show loading spinner
            showLoading: function(button) {
                const originalText = button.innerHTML;
                button.innerHTML = '<span class="loading"></span> Loading...';
                button.disabled = true;
                return originalText;
            },
            
            // Hide loading spinner
            hideLoading: function(button, originalText) {
                button.innerHTML = originalText;
                button.disabled = false;
            },
            
            // Show success message
            showSuccess: function(message) {
                this.showAlert('success', message);
            },
            
            // Show error message
            showError: function(message) {
                this.showAlert('danger', message);
            },
            
            // Show warning message
            showWarning: function(message) {
                this.showAlert('warning', message);
            },
            
            // Show info message
            showInfo: function(message) {
                this.showAlert('info', message);
            },
            
            // Show alert
            showAlert: function(type, message) {
                const alertDiv = document.createElement('div');
                alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
                alertDiv.innerHTML = `
                    <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'danger' ? 'exclamation-triangle' : type === 'warning' ? 'exclamation-triangle' : 'info-circle'} me-2"></i>
                    ${message}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                `;
                
                const container = document.querySelector('.main-content');
                container.insertBefore(alertDiv, container.firstChild);
                
                // Auto-dismiss after 5 seconds
                setTimeout(() => {
                    if (alertDiv.parentNode) {
                        alertDiv.remove();
                    }
                }, 5000);
            },
            
            // Confirm action
            confirmAction: function(message, callback) {
                if (confirm(message)) {
                    callback();
                }
            },
            
            // Format date
            formatDate: function(date) {
                return new Date(date).toLocaleDateString('en-US', {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric'
                });
            },
            
            // Format currency
            formatCurrency: function(amount) {
                return new Intl.NumberFormat('en-US', {
                    style: 'currency',
                    currency: 'KSH'
                }).format(amount);
            },
            
            // Validate form
            validateForm: function(formId) {
                const form = document.getElementById(formId);
                if (!form) return false;
                
                const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
                let isValid = true;
                
                inputs.forEach(input => {
                    if (!input.value.trim()) {
                        input.classList.add('is-invalid');
                        isValid = false;
                    } else {
                        input.classList.remove('is-invalid');
                    }
                });
                
                return isValid;
            },
            
            // Reset form
            resetForm: function(formId) {
                const form = document.getElementById(formId);
                if (form) {
                    form.reset();
                    form.querySelectorAll('.is-invalid').forEach(input => {
                        input.classList.remove('is-invalid');
                    });
                }
            },
            
            // Export table to CSV
            exportTableToCSV: function(tableId, filename) {
                const table = document.getElementById(tableId);
                if (!table) return;
                
                let csv = [];
                const rows = table.querySelectorAll('tr');
                
                for (let i = 0; i < rows.length; i++) {
                    let row = [], cols = rows[i].querySelectorAll('td, th');
                    
                    for (let j = 0; j < cols.length; j++) {
                        let text = cols[j].innerText.replace(/"/g, '""');
                        row.push('"' + text + '"');
                    }
                    
                    csv.push(row.join(','));
                }
                
                const csvContent = csv.join('\n');
                const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                const link = document.createElement('a');
                
                if (link.download !== undefined) {
                    const url = URL.createObjectURL(blob);
                    link.setAttribute('href', url);
                    link.setAttribute('download', filename);
                    link.style.visibility = 'hidden';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                }
            },
            
            // Print page
            printPage: function() {
                window.print();
            },
            
            // Toggle sidebar on mobile
            toggleSidebar: function() {
                const sidebar = document.querySelector('.sidebar');
                sidebar.classList.toggle('show');
            }
        };
        
        // Initialize common functionality
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide alerts after 5 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    if (alert.parentNode) {
                        alert.remove();
                    }
                }, 5000);
            });
            
            // Add mobile menu toggle
            const navbar = document.querySelector('.navbar');
            if (window.innerWidth <= 768) {
                const toggleBtn = document.createElement('button');
                toggleBtn.className = 'btn btn-outline-light d-md-none';
                toggleBtn.innerHTML = '<i class="fas fa-bars"></i>';
                toggleBtn.onclick = AdminUtils.toggleSidebar;
                navbar.querySelector('.container-fluid').insertBefore(toggleBtn, navbar.querySelector('.navbar-nav'));
            }
            
            // Add form validation
            const forms = document.querySelectorAll('form[data-validate]');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    if (!AdminUtils.validateForm(form.id)) {
                        e.preventDefault();
                        AdminUtils.showError('Please fill in all required fields.');
                    }
                });
            });
            
            // Add confirmation to delete buttons
            const deleteButtons = document.querySelectorAll('[data-confirm]');
            deleteButtons.forEach(button => {
                button.addEventListener('click', function(e) {
                    const message = this.getAttribute('data-confirm');
                    if (!confirm(message)) {
                        e.preventDefault();
                    }
                });
            });
            
            // Add loading states to submit buttons
            const submitButtons = document.querySelectorAll('button[type="submit"]');
            submitButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const originalText = AdminUtils.showLoading(this);
                    setTimeout(() => {
                        AdminUtils.hideLoading(this, originalText);
                    }, 2000);
                });
            });
        });
        
        // Global error handler
        window.addEventListener('error', function(e) {
            console.error('JavaScript error:', e.error);
            AdminUtils.showError('An error occurred. Please try again.');
        });
        
        // Global AJAX error handler
        if (typeof $ !== 'undefined') {
            $(document).ajaxError(function(event, xhr, settings, error) {
                AdminUtils.showError('Network error. Please check your connection.');
            });
        }
    </script>
    
    <?php if (isset($page_scripts)): ?>
        <?php echo $page_scripts; ?>
    <?php endif; ?>
</body>
</html> 