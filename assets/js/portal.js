/* portal.js — Shared Portal JavaScript */

// ─── Sidebar Toggle ───────────────────────────────────────────
document.addEventListener('DOMContentLoaded', function () {
  const sidebar     = document.getElementById('portalSidebar');
  const mainContent = document.getElementById('mainContent');
  const toggleBtn   = document.getElementById('sidebarToggle');
  const overlay     = document.getElementById('sidebarOverlay');

  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', function () {
      const isMobile = window.innerWidth < 992;
      if (isMobile) {
        sidebar.classList.toggle('mobile-open');
        if (overlay) overlay.classList.toggle('active');
      } else {
        sidebar.classList.toggle('collapsed');
        if (mainContent) mainContent.classList.toggle('expanded');
        // Persist state
        const isCollapsed = sidebar.classList.contains('collapsed');
        localStorage.setItem('sidebarCollapsed', isCollapsed ? '1' : '0');
      }
    });
  }

  if (overlay) {
    overlay.addEventListener('click', function () {
      if (sidebar) sidebar.classList.remove('mobile-open');
      overlay.classList.remove('active');
    });
  }

  // Restore sidebar state on desktop
  const storedState = localStorage.getItem('sidebarCollapsed');
  if (storedState === '1' && sidebar && window.innerWidth >= 992) {
    sidebar.classList.add('collapsed');
    if (mainContent) mainContent.classList.add('expanded');
  }
});

// ─── Password Show/Hide Toggle ────────────────────────────────
document.querySelectorAll('.toggle-password').forEach(function (btn) {
  btn.addEventListener('click', function () {
    const targetId = this.dataset.target;
    const input = document.getElementById(targetId);
    if (!input) return;
    if (input.type === 'password') {
      input.type = 'text';
      this.innerHTML = '<i class="fas fa-eye-slash"></i>';
    } else {
      input.type = 'password';
      this.innerHTML = '<i class="fas fa-eye"></i>';
    }
  });
});

// ─── Auto-Dismiss Alerts ──────────────────────────────────────
document.querySelectorAll('.alert-custom').forEach(function (alert) {
  setTimeout(function () {
    alert.style.transition = 'opacity 0.5s';
    alert.style.opacity = '0';
    setTimeout(function () { alert.remove(); }, 500);
  }, 4500);
});

// ─── Toast Notification Helper ────────────────────────────────
function showToast(message, type) {
  type = type || 'info';
  let container = document.getElementById('toastContainer');
  if (!container) {
    container = document.createElement('div');
    container.id = 'toastContainer';
    container.className = 'toast-container-custom';
    document.body.appendChild(container);
  }

  const icons = { success: 'fa-check-circle', error: 'fa-times-circle', info: 'fa-info-circle' };
  const iconClass = icons[type] || 'fa-info-circle';

  const toast = document.createElement('div');
  toast.className = 'toast-item toast-' + type;
  toast.innerHTML = '<i class="fas ' + iconClass + '"></i><span>' + message + '</span>';
  container.appendChild(toast);

  setTimeout(function () {
    toast.style.transition = 'opacity 0.4s, transform 0.4s';
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(40px)';
    setTimeout(function () { toast.remove(); }, 400);
  }, 3500);
}

// ─── DataTables Init (for all .datatable class tables) ────────
document.addEventListener('DOMContentLoaded', function () {
  if (typeof $ !== 'undefined' && $.fn.DataTable) {
    $('.datatable').DataTable({
      responsive: true,
      pageLength: 10,
      language: {
        search: '',
        searchPlaceholder: 'Search...',
        lengthMenu: 'Show _MENU_',
        info: 'Showing _START_–_END_ of _TOTAL_',
        paginate: {
          previous: '<i class="fas fa-chevron-left"></i>',
          next: '<i class="fas fa-chevron-right"></i>'
        }
      },
      dom: '<"dt-top-row d-flex justify-content-between align-items-center mb-3"fl>rt<"dt-bottom-row d-flex justify-content-between align-items-center mt-3"ip>',
      columnDefs: [{ orderable: false, targets: '_all' }]
    });
  }
});

// ─── Active sidebar item highlight ───────────────────────────
document.addEventListener('DOMContentLoaded', function () {
  const currentPath = window.location.pathname.split('/').pop();
  document.querySelectorAll('.sidebar-item[data-page]').forEach(function (item) {
    if (item.dataset.page === currentPath) {
      item.classList.add('active');
    }
  });
});
