<script setup>
import { computed } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import api from '../services/api';
import { clearSession, user } from '../services/auth';

const router = useRouter();
const currentUser = computed(() => user.value);

const adminLinks = [
  { to: '/stock', label: 'Daftar Stok', icon: 'inventory_2' },
  { to: '/stock-logs', label: 'Kartu Stok', icon: 'swap_vert' },
  { to: '/categories', label: 'Kategori', icon: 'category' },
  { to: '/products', label: 'Produk', icon: 'package_2' },
  { to: '/reports', label: 'Laporan', icon: 'bar_chart' },
];

const kasirLinks = [{ to: '/pos', label: 'Kasir', icon: 'storefront' }];

const links = computed(() =>
  currentUser.value?.role === 'admin' ? adminLinks : kasirLinks,
);

const homePath = computed(() =>
  currentUser.value?.role === 'admin' ? '/products' : '/pos',
);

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
</script>

<template>
  <header v-if="currentUser" class="topbar">
    <div class="topbar-inner">
      <div class="topbar-left">
        <RouterLink :to="homePath" class="brand">
          <span class="logo-mark">
            <span class="material-symbols-outlined" aria-hidden="true">point_of_sale</span>
          </span>
          <span>Mini POS</span>
        </RouterLink>

        <nav class="nav-links" aria-label="Navigasi Utama">
          <RouterLink v-for="link in links" :key="link.to" :to="link.to" class="nav-link">
            <span class="material-symbols-outlined" aria-hidden="true">{{ link.icon }}</span>
            <span>{{ link.label }}</span>
          </RouterLink>
        </nav>
      </div>

      <div class="topbar-right">
        <div class="user-pill">
          <span class="material-symbols-outlined" aria-hidden="true">account_circle</span>
          <span class="user-label">{{ currentUser.name }} ({{ currentUser.role }})</span>
        </div>
        <button type="button" class="btn btn-secondary btn-sm" @click="handleLogout">
          <span class="material-symbols-outlined" aria-hidden="true">logout</span>
          <span>Logout</span>
        </button>
      </div>
    </div>
  </header>
</template>
