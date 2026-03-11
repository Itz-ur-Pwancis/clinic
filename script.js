/* ============================================
   BCP CLINIC - Professional JavaScript
   Bestlink College of Philippines
   ============================================ */

// ============================================
// Toast Notification System
// ============================================
class Toast {
    static container = null;

    static init() {
        if (!this.container) {
            this.container = document.createElement('div');
            this.container.className = 'toast-container';
            document.body.appendChild(this.container);
        }
    }

    static show(options) {
        this.init();
        
        const { type = 'info', title, message, duration = 4000 } = options;
        
        const icons = {
            success: '&#10004;',
            error: '&#10006;',
            warning: '&#9888;',
            info: '&#8505;'
        };

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        toast.innerHTML = `
            <span class="toast-icon">${icons[type]}</span>
            <div class="toast-content">
                <div class="toast-title">${title}</div>
                <div class="toast-message">${message}</div>
            </div>
            <button class="toast-close" onclick="this.parentElement.remove()">&times;</button>
        `;

        this.container.appendChild(toast);

        // Auto remove
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease forwards';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }

    static success(message, title = 'Success') {
        this.show({ type: 'success', title, message });
    }

    static error(message, title = 'Error') {
        this.show({ type: 'error', title, message });
    }

    static warning(message, title = 'Warning') {
        this.show({ type: 'warning', title, message });
    }

    static info(message, title = 'Info') {
        this.show({ type: 'info', title, message });
    }
}

// ============================================
// Modal System
// ============================================
class Modal {
    static init() {
        // Create modal overlay if not exists
        if (!document.querySelector('.modal-overlay')) {
            const overlay = document.createElement('div');
            overlay.className = 'modal-overlay';
            overlay.innerHTML = `
                <div class="modal">
                    <div class="modal-header">
                        <h3 class="modal-title"></h3>
                        <button class="modal-close">&times;</button>
                    </div>
                    <div class="modal-body"></div>
                    <div class="modal-footer"></div>
                </div>
            `;
            document.body.appendChild(overlay);

            // Close handlers
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) this.close();
            });
            
            overlay.querySelector('.modal-close').addEventListener('click', () => this.close());
            
            // ESC key
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') this.close();
            });
        }
    }

    static open(options) {
        this.init();
        const overlay = document.querySelector('.modal-overlay');
        const modal = overlay.querySelector('.modal');
        
        const { title, body, footer, size = 'md' } = options;
        
        modal.className = `modal modal-${size}`;
        overlay.querySelector('.modal-title').textContent = title;
        overlay.querySelector('.modal-body').innerHTML = body;
        overlay.querySelector('.modal-footer').innerHTML = footer || '';
        
        overlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    static close() {
        const overlay = document.querySelector('.modal-overlay');
        if (overlay) {
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    static confirm(options) {
        const { title = 'Confirm', message, onConfirm, onCancel } = options;
        
        this.open({
            title,
            body: `<p style="color: var(--gray-600);">${message}</p>`,
            footer: `
                <button class="btn btn-secondary" onclick="Modal.close(); ${onCancel || ''}">Cancel</button>
                <button class="btn btn-danger" onclick="Modal.close(); ${onConfirm}">Confirm</button>
            `
        });
    }

    static alert(options) {
        const { title = 'Alert', message, onOk } = options;
        
        this.open({
            title,
            body: `<p style="color: var(--gray-600);">${message}</p>`,
            footer: `<button class="btn btn-primary" onclick="Modal.close(); ${onOk || ''}">OK</button>`
        });
    }
}

// ============================================
// Loading Overlay
// ============================================
class Loading {
    static show(message = 'Loading...') {
        if (!document.querySelector('.loading-overlay')) {
            const overlay = document.createElement('div');
            overlay.className = 'loading-overlay';
            overlay.id = 'loadingOverlay';
            overlay.innerHTML = `
                <div class="spinner"></div>
                <div class="loading-text">${message}</div>
            `;
            document.body.appendChild(overlay);
        } else {
            document.querySelector('.loading-text').textContent = message;
            document.querySelector('.loading-overlay').style.display = 'flex';
        }
    }

    static hide() {
        const overlay = document.querySelector('.loading-overlay');
        if (overlay) {
            overlay.style.display = 'none';
        }
    }
}

// ============================================
// Sidebar Toggle
// ============================================
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const main = document.getElementById('main');
    const hamburger = document.querySelector('.hamburger');
    
    if (window.innerWidth <= 1024) {
        sidebar.classList.toggle('active');
    } else {
        sidebar.classList.toggle('collapsed');
        main.classList.toggle('shifted');
    }
}

// Close sidebar when clicking outside on mobile
document.addEventListener('click', (e) => {
    const sidebar = document.getElementById('sidebar');
    const hamburger = document.querySelector('.hamburger');
    
    if (window.innerWidth <= 1024 && 
        sidebar && 
        sidebar.classList.contains('active') &&
        !sidebar.contains(e.target) &&
        !hamburger.contains(e.target)) {
        sidebar.classList.remove('active');
    }
});

// ============================================
// Set Active Menu Item
// ============================================
function setActive(element) {
    const links = document.querySelectorAll('.menu a');
    links.forEach(link => link.classList.remove('active'));
    if (element) {
        element.classList.add('active');
    }
}

// ============================================
// Sign Out Function
// ============================================
function signOut() {
    Modal.confirm({
        title: 'Sign Out',
        message: 'Are you sure you want to sign out?',
        onConfirm: `window.location.href = 'login.html'`
    });
}

// ============================================
// Format Date
// ============================================
function formatDate(date, format = 'short') {
    const d = new Date(date);
    
    if (format === 'short') {
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    } else if (format === 'long') {
        return d.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' });
    } else if (format === 'time') {
        return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    } else if (format === 'datetime') {
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) + ' ' + 
               d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' });
    }
    
    return d.toLocaleDateString();
}

// ============================================
// Search/Filter Function
// ============================================
function searchTable(tableId, searchInputId) {
    const input = document.getElementById(searchInputId);
    const filter = input.value.toUpperCase();
    const table = document.getElementById(tableId);
    const rows = table.getElementsByTagName('tr');

    for (let i = 1; i < rows.length; i++) {
        let show = false;
        const cells = rows[i].getElementsByTagName('td');
        
        for (let j = 0; j < cells.length; j++) {
            if (cells[j]) {
                const text = cells[j].textContent || cells[j].innerText;
                if (text.toUpperCase().indexOf(filter) > -1) {
                    show = true;
                    break;
                }
            }
        }
        
        rows[i].style.display = show ? '' : 'none';
    }
}

// ============================================
// Generate Random ID
// ============================================
function generateId(prefix = 'ID') {
    const timestamp = Date.now().toString().slice(-6);
    const random = Math.floor(Math.random() * 1000).toString().padStart(3, '0');
    return `${prefix}-${timestamp}-${random}`;
}

// ============================================
// Form Validation
// ============================================
function validateForm(formId) {
    const form = document.getElementById(formId);
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    let isValid = true;

    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.style.borderColor = 'var(--danger)';
            isValid = false;
        } else {
            input.style.borderColor = 'var(--gray-200)';
        }
    });

    return isValid;
}

// ============================================
// Add animation on scroll
// ============================================
function animateOnScroll() {
    const elements = document.querySelectorAll('.card, .stat-card');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('fade-in');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    elements.forEach(el => observer.observe(el));
}

// ============================================
// Initialize common features
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    // Add fade-in class to cards
    animateOnScroll();
    
    // Auto-close mobile menu on link click
    document.querySelectorAll('.menu a').forEach(link => {
        link.addEventListener('click', () => {
            if (window.innerWidth <= 1024) {
                const sidebar = document.getElementById('sidebar');
                if (sidebar) sidebar.classList.remove('active');
            }
        });
    });
});

// ============================================
// Export to Excel (Simple CSV)
// ============================================
function exportToCSV(tableId, filename = 'export.csv') {
    const table = document.getElementById(tableId);
    let csv = [];
    
    const rows = table.querySelectorAll('tr');
    rows.forEach(row => {
        const cols = row.querySelectorAll('td, th');
        const rowData = [];
        cols.forEach(col => {
            rowData.push('"' + col.innerText.replace(/"/g, '""') + '"');
        });
        csv.push(rowData.join(','));
    });
    
    const csvFile = new Blob([csv.join('\n')], { type: 'text/csv' });
    const downloadLink = document.createElement('a');
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = 'none';
    document.body.appendChild(downloadLink);
    downloadLink.click();
}

// ============================================
// Print Function
// ============================================
function printElement(elementId) {
    const element = document.getElementById(elementId);
    const printWindow = window.open('', '', 'height=600,width=800');
    
    printWindow.document.write('<html><head><title>Print</title>');
    printWindow.document.write('<style>body{font-family:Arial,sans-serif;padding:20px;}</style>');
    printWindow.document.write('</head><body>');
    printWindow.document.write(element.innerHTML);
    printWindow.document.write('</body></html>');
    
    printWindow.document.close();
    printWindow.print();
}

