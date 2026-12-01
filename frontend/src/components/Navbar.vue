<script setup>
import { useRouter, RouterLink } from 'vue-router';
import api from '../services/api';
import { clearSession, user } from '../services/auth';

const router = useRouter();

const links = [
  { to: '/pos', label: 'Kasir', icon: 'storefront' },
  { to: '/history', label: 'Riwayat', icon: 'history' },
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
</script>

<template>
  <header v-if="user" class="topbar">
    <div class="topbar-inner">
      <div class="topbar-left">
        <RouterLink to="/pos" class="brand">
          <span class="logo-mark" aria-hidden="true">
            <span class="material-symbols-outlined">point_of_sale</span>
          </span>
          <span>Mini POS</span>
        </RouterLink>

        <nav class="nav-links" aria-label="Navigasi Kasir">
          <RouterLink v-for="link in links" :key="link.to" :to="link.to" class="nav-link">
            <span class="material-symbols-outlined" aria-hidden="true">{{ link.icon }}</span>
            <span>{{ link.label }}</span>
          </RouterLink>
        </nav>
      </div>

      <div class="topbar-right">
        <div class="user-pill">
          <span class="material-symbols-outlined" aria-hidden="true">account_circle</span>
          <span class="user-label">{{ user.name }}</span>
        </div>
        <button type="button" class="btn btn-secondary btn-sm" @click="handleLogout">
          <span class="material-symbols-outlined" aria-hidden="true">logout</span>
          <span>Keluar</span>
        </button>
      </div>
    </div>
  </header>
</template>
