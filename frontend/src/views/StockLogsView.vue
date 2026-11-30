<script setup>
import { ref, onMounted } from 'vue';
import api, { errorMessage } from '../services/api';
import { handleProductImageError, productImageUrl } from '../services/productImage';

const logs = ref([]);
const products = ref([]);
const selectedProduct = ref('');
const selectedType = ref('');
const loading = ref(false);
const errorMsg = ref('');

const loadFilters = async () => {
  try {
    const { data } = await api.get('/products');
    products.value = data.data;
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal memuat daftar produk.');
  }
};

const fetchLogs = async () => {
  loading.value = true;
  errorMsg.value = '';
  try {
    const params = {};
    if (selectedProduct.value) {
      params.product_id = selectedProduct.value;
    }
    if (selectedType.value) {
      params.type = selectedType.value;
    }

    const { data } = await api.get('/stock-logs', { params });
    logs.value = data.data;
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal memuat riwayat mutasi stok.');
  } finally {
    loading.value = false;
  }
};

const formatDate = (value) =>
  new Date(value).toLocaleString('id-ID', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });

onMounted(async () => {
  await loadFilters();
  await fetchLogs();
});
</script>

<template>
  <main class="page">
    <header>
      <h1 class="page-title">Kartu Stok (Riwayat Mutasi Stok)</h1>
      <p class="page-subtitle">Audit trail seluruh perubahan stok masuk dan keluar produk.</p>
    </header>

    <section class="section-card filter-grid">
      <label class="field">
        <span class="field-label">Produk</span>
        <select v-model="selectedProduct" class="select" @change="fetchLogs">
          <option value="">Semua Produk</option>
          <option v-for="product in products" :key="product.id" :value="product.id">
            {{ product.sku }} - {{ product.name }}
          </option>
        </select>
      </label>

      <label class="field">
        <span class="field-label">Jenis Mutasi</span>
        <select v-model="selectedType" class="select" @change="fetchLogs">
          <option value="">Semua Mutasi</option>
          <option value="in">Masuk (IN)</option>
          <option value="out">Keluar (OUT)</option>
        </select>
      </label>
    </section>

    <div v-if="errorMsg" class="alert alert-error" role="alert">
      <span class="material-symbols-outlined" aria-hidden="true">error</span>
      <span>{{ errorMsg }}</span>
    </div>

    <p v-if="loading" class="loading-state" role="status">Memuat riwayat mutasi...</p>

    <div class="table-card">
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Waktu</th>
              <th scope="col">Produk</th>
              <th scope="col">Jenis Mutasi</th>
              <th scope="col" class="text-right">Perubahan</th>
              <th scope="col" class="text-right">Sisa Stok</th>
              <th scope="col">Keterangan</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="log in logs" :key="log.id">
              <td class="cell-muted tabular-nums">{{ formatDate(log.created_at) }}</td>
              <td>
                <div class="product-cell">
                  <img
                    class="table-photo"
                    :src="productImageUrl(log.product)"
                    :alt="log.product?.name || 'Produk'"
                    loading="lazy"
                    @error="handleProductImageError"
                  />
                  <span>{{ log.product?.sku }} - {{ log.product?.name }}</span>
                </div>
              </td>
              <td>
                <span v-if="log.type === 'in'" class="badge badge-in">Masuk (IN)</span>
                <span v-else class="badge badge-out">Keluar (OUT)</span>
              </td>
              <td
                class="text-right cell-title tabular-nums"
                :style="{ color: log.type === 'in' ? 'var(--success)' : 'var(--error)' }"
              >
                {{ log.type === 'in' ? '+' : '-' }}{{ log.quantity }}
              </td>
              <td class="text-right cell-title tabular-nums">{{ log.balance_after }}</td>
              <td class="cell-muted">{{ log.note || '-' }}</td>
            </tr>
            <tr v-if="!loading && logs.length === 0">
              <td colspan="6" class="empty-state">Belum ada data mutasi stok.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</template>
