<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import api from '../services/api';
import { clearSession, user } from '../services/auth';

const router = useRouter();
const open = ref(false);

const groups = [
  {
    label: 'Ringkasan',
    links: [{ to: '/dashboard', label: 'Dashboard', icon: 'dashboard' }],
  },
  {
    label: 'Inventori',
    links: [
      { to: '/products', label: 'Produk', icon: 'package_2' },
      { to: '/categories', label: 'Kategori', icon: 'category' },
      { to: '/stock', label: 'Daftar Stok', icon: 'inventory_2' },
      { to: '/stock-logs', label: 'Kartu Stok', icon: 'swap_vert' },
    ],
  },
  {
    label: 'Laporan',
    links: [{ to: '/reports', label: 'Rekap Transaksi', icon: 'bar_chart' }],
  },
];

const handleLogout = async () => {
  try {
    await api.post('/logout');
  } catch (_) {
    // Abaikan error token expire saat logout
  } finally {
    clearSession();
    router.push('/login');
  }
};

const handleEscape = (event) => {
  if (event.key === 'Escape') {
    open.value = false;
  }
};

const closeSidebar = () => {
  open.value = false;
};

onMounted(() => window.addEventListener('keydown', handleEscape));
onUnmounted(() => window.removeEventListener('keydown', handleEscape));
</script>

<template>
  <button
    type="button"
    class="btn btn-primary btn-icon sidebar-toggle"
    :class="{ 'is-hidden': open }"
    :aria-expanded="open"
    aria-controls="admin-sidebar"
    aria-label="Buka navigasi admin"
    @click="open = true"
  >
    <span class="material-symbols-outlined" aria-hidden="true">menu</span>
  </button>

  <Transition name="fade">
    <div v-if="open" class="sidebar-backdrop" @click="closeSidebar"></div>
  </Transition>

  <aside id="admin-sidebar" class="sidebar" :class="{ 'is-open': open }">
    <!-- Brand -->
    <div class="sidebar-brand-row">
      <RouterLink to="/dashboard" class="brand" @click="closeSidebar">
        <span class="logo-mark" aria-hidden="true">
          <span class="material-symbols-outlined">point_of_sale</span>
        </span>
        <span class="brand-name">Mini POS</span>
      </RouterLink>
      <button
        type="button"
        class="btn btn-secondary btn-icon sidebar-close"
        aria-label="Tutup navigasi admin"
        @click="closeSidebar"
      >
        <span class="material-symbols-outlined" aria-hidden="true">close</span>
      </button>
    </div>

    <!-- Navigation -->
    <nav class="sidebar-nav" aria-label="Navigasi Admin">
      <div v-for="group in groups" :key="group.label" class="sidebar-group">
        <p class="sidebar-label">{{ group.label }}</p>
        <RouterLink
          v-for="link in group.links"
          :key="link.to"
          :to="link.to"
          class="sidebar-link"
          @click="closeSidebar"
        >
          <span class="material-symbols-outlined sidebar-link-icon" aria-hidden="true">
            {{ link.icon }}
          </span>
          <span class="sidebar-link-text">{{ link.label }}</span>
        </RouterLink>
      </div>
    </nav>

    <!-- Footer -->
    <div class="sidebar-footer">
      <div class="sidebar-user">
        <span class="material-symbols-outlined sidebar-user-icon" aria-hidden="true">
          account_circle
        </span>
        <div class="sidebar-user-text">
          <strong>{{ user?.name }}</strong>
          <span>{{ user?.role }}</span>
        </div>
      </div>
      <button type="button" class="btn btn-secondary btn-sm sidebar-logout" @click="handleLogout">
        <span class="material-symbols-outlined" aria-hidden="true">logout</span>
        <span>Keluar</span>
      </button>
    </div>
  </aside>
</template>

<style scoped>
/* ===== Sidebar container ===== */
.sidebar {
  position: fixed;
  top: 0;
  left: 0;
  z-index: 50;
  display: flex;
  flex-direction: column;
  width: 280px;
  height: 100vh;
  background: var(--surface);
  border-right: 1px solid var(--line);
  transform: translateX(-100%);
  transition: transform 0.28s cubic-bezier(0.4, 0, 0.2, 1);
  box-shadow: 0 12px 40px rgba(25, 24, 20, 0.12);
}

.sidebar.is-open {
  transform: translateX(0);
}

/* ===== Brand row ===== */
.sidebar-brand-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  padding: 22px 24px;
  border-bottom: 1px solid var(--line);
}

.brand {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  font-family: var(--font-display);
  font-size: 1.05rem;
  color: var(--ink);
  text-decoration: none;
}

.logo-mark {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 38px;
  height: 38px;
  border-radius: var(--radius-md);
  background: var(--ink);
  color: var(--paper);
}

.logo-mark .material-symbols-outlined {
  font-size: 20px;
}

.brand-name {
  line-height: 1;
}

/* ===== Navigation ===== */
.sidebar-nav {
  flex: 1 1 auto;
  overflow-y: auto;
  padding: 20px 16px;
  display: flex;
  flex-direction: column;
  gap: 24px;
}

.sidebar-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.sidebar-label {
  margin: 0 0 6px;
  padding: 0 12px;
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.08em;
  text-transform: uppercase;
  color: var(--muted);
}

.sidebar-link {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 11px 12px;
  border-radius: 10px;
  font-size: 0.92rem;
  font-weight: 500;
  color: var(--ink-2);
  text-decoration: none;
  line-height: 1.25;
  transition: background-color 0.18s ease, color 0.18s ease;
}

.sidebar-link:hover {
  background: var(--surface-2);
  color: var(--ink);
}

.router-link-active.sidebar-link {
  background: var(--ink);
  color: var(--paper);
  font-weight: 600;
}

.sidebar-link-icon {
  font-size: 22px;
  flex-shrink: 0;
  opacity: 0.85;
}

.router-link-active.sidebar-link .sidebar-link-icon {
  opacity: 1;
}

.sidebar-link-text {
  flex: 1 1 auto;
}

/* ===== Footer ===== */
.sidebar-footer {
  flex-shrink: 0;
  padding: 20px 16px 24px;
  border-top: 1px solid var(--line);
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.sidebar-user {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 12px;
  border-radius: 10px;
  background: var(--surface-low);
}

.sidebar-user-icon {
  font-size: 30px;
  flex-shrink: 0;
  color: var(--muted);
}

.sidebar-user-text {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.sidebar-user-text strong {
  font-size: 0.9rem;
  color: var(--ink);
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.sidebar-user-text span {
  font-size: 0.78rem;
  color: var(--muted);
}

.sidebar-logout {
  width: 100%;
  justify-content: center;
}

.sidebar-logout .material-symbols-outlined {
  font-size: 20px;
}

/* ===== Toggle button ===== */
.sidebar-toggle {
  position: fixed;
  top: 16px;
  left: 16px;
  z-index: 49;
  transition: opacity 0.2s ease, transform 0.2s ease;
}

.sidebar-toggle.is-hidden {
  opacity: 0;
  pointer-events: none;
  transform: translateX(-8px);
}

/* ===== Backdrop ===== */
.sidebar-backdrop {
  position: fixed;
  inset: 0;
  z-index: 48;
  background: rgba(25, 24, 20, 0.45);
}

.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.25s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

/* ===== Desktop: persistent sidebar ===== */
@media (min-width: 1024px) {
  .sidebar {
    transform: translateX(0);
    box-shadow: none;
  }

  .sidebar-toggle {
    display: none;
  }

  .sidebar-close {
    display: none;
  }

  .sidebar-backdrop {
    display: none;
  }
}
</style>
