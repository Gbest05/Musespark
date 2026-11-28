/* assets/js/main.js */

document.addEventListener("DOMContentLoaded", function () {
    // Dismiss Page Loading Screen
    const loader = document.getElementById("loader-wrapper");
    if (loader) {
        setTimeout(function() {
            loader.style.opacity = '0';
            setTimeout(function() {
                loader.style.display = 'none';
            }, 500);
        }, 300);
    }

    // Toggle Sidebar
    const sidebarCollapse = document.querySelectorAll(".sidebarCollapseBtn");
    const sidebar = document.getElementById("sidebar");
    const content = document.getElementById("content");
    
    if (sidebarCollapse.length > 0 && sidebar) {
        sidebarCollapse.forEach(btn => {
            btn.addEventListener("click", function () {
                sidebar.classList.toggle("active");
                if (content) {
                    content.classList.toggle("active");
                }
            });
        });
    }

    // Initialize Tooltips & Popovers (Bootstrap)
    if (typeof bootstrap !== 'undefined') {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });
    }

    // Global Password Visibility Toggle
    const passwordToggles = document.querySelectorAll(".password-toggle-btn");
    passwordToggles.forEach(btn => {
        btn.addEventListener("click", function () {
            const inputGroup = this.closest(".input-group");
            if (inputGroup) {
                const input = inputGroup.querySelector("input");
                const icon = this.querySelector("i");
                if (input && icon) {
                    if (input.type === "password") {
                        input.type = "text";
                        icon.classList.remove("fa-eye");
                        icon.classList.add("fa-eye-slash");
                    } else {
                        input.type = "password";
                        icon.classList.remove("fa-eye-slash");
                        icon.classList.add("fa-eye");
                    }
                }
            }
        });
    });
});

/**
 * Toast Notification system helper
 * Creates a floating toast notification dynamically.
 */
function showNotification(message, type = 'success') {
    // Check if toast container exists
    let container = document.getElementById('toast-notification-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-notification-container';
        container.style.position = 'fixed';
        container.style.top = '20px';
        container.style.right = '20px';
        container.style.zIndex = '99999';
        container.style.display = 'flex';
        container.style.flexDirection = 'column';
        container.style.gap = '10px';
        document.body.appendChild(container);
    }

    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white border-0 show`;
    toast.role = 'alert';
    toast.ariaLive = 'assertive';
    toast.ariaAtomic = 'true';
    
    const bgClass = type === 'success' ? 'bg-success' : (type === 'danger' ? 'bg-danger' : 'bg-warning');
    toast.classList.add(bgClass);

    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;

    container.appendChild(toast);

    // Auto remove after 4 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 4000);
}
