<script setup>
import { computed } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import api from '../services/api';
import { clearSession, user } from '../services/auth';

const router = useRouter();
const currentUser = computed(() => user.value);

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
  <nav v-if="currentUser" class="navbar">
    <div class="brand">Mini POS</div>
    <div class="links">
      <RouterLink to="/pos">Kasir</RouterLink>
      <RouterLink to="/stock">Daftar Stok</RouterLink>
      <template v-if="currentUser.role === 'admin'">
        <RouterLink to="/stock-logs">Kartu Stok</RouterLink>
        <RouterLink to="/categories">Kategori</RouterLink>
        <RouterLink to="/products">Produk</RouterLink>
        <RouterLink to="/reports">Laporan</RouterLink>
      </template>
    </div>
    <div class="user-box">
      <span>{{ currentUser.name }} ({{ currentUser.role }})</span>
      <button type="button" @click="handleLogout">Logout</button>
    </div>
  </nav>
</template>

<style scoped>
.navbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 20px;
  background: #1e293b;
  color: #fff;
  gap: 16px;
}
.brand {
  font-weight: 700;
}
.links {
  display: flex;
  gap: 14px;
}
.links a {
  color: #cbd5e1;
  text-decoration: none;
}
.links a.router-link-active {
  color: #38bdf8;
  font-weight: 600;
}
.user-box {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 0.9rem;
}
button {
  padding: 6px 12px;
  cursor: pointer;
}
</style>
