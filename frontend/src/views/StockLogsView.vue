<script setup>
import { ref, onMounted } from 'vue';
import api, { errorMessage } from '../services/api';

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

onMounted(async () => {
  await loadFilters();
  await fetchLogs();
});
</script>

<template>
  <div>
    <h2>Kartu Stok (Riwayat Mutasi Stok)</h2>

    <div class="filter-bar">
      <label for="log-product">Produk</label>
      <select id="log-product" v-model="selectedProduct" @change="fetchLogs">
        <option value="">Semua Produk</option>
        <option v-for="product in products" :key="product.id" :value="product.id">
          {{ product.sku }} - {{ product.name }}
        </option>
      </select>

      <label for="log-type">Jenis Mutasi</label>
      <select id="log-type" v-model="selectedType" @change="fetchLogs">
        <option value="">Semua Mutasi</option>
        <option value="in">Masuk (IN)</option>
        <option value="out">Keluar (OUT)</option>
      </select>
    </div>

    <p v-if="errorMsg" class="error" role="alert">{{ errorMsg }}</p>
    <p v-if="loading" class="muted" role="status">Memuat riwayat mutasi...</p>

    <table v-else>
      <thead>
        <tr>
          <th scope="col">Waktu</th>
          <th scope="col">Produk</th>
          <th scope="col">Jenis Mutasi</th>
          <th scope="col">Jumlah Perubahan</th>
          <th scope="col">Sisa Stok</th>
          <th scope="col">Keterangan</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="log in logs" :key="log.id">
          <td>{{ new Date(log.created_at).toLocaleString('id-ID') }}</td>
          <td>{{ log.product?.sku }} - {{ log.product?.name }}</td>
          <td>
            <span :class="log.type === 'in' ? 'badge-in' : 'badge-out'">
              {{ log.type === 'in' ? 'Masuk (IN)' : 'Keluar (OUT)' }}
            </span>
          </td>
          <td>{{ log.type === 'in' ? '+' : '-' }}{{ log.quantity }}</td>
          <td><strong>{{ log.balance_after }}</strong></td>
          <td>{{ log.note || '-' }}</td>
        </tr>
        <tr v-if="logs.length === 0">
          <td colspan="6">Belum ada data mutasi stok.</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
.filter-bar {
  display: flex;
  gap: 10px;
  align-items: center;
  flex-wrap: wrap;
  margin-bottom: 16px;
}
select {
  padding: 7px 10px;
}
table {
  width: 100%;
  border-collapse: collapse;
}
th,
td {
  border: 1px solid #cbd5e1;
  padding: 8px;
  text-align: left;
}
.badge-in {
  color: #15803d;
  font-weight: 600;
}
.badge-out {
  color: #b91c1c;
  font-weight: 600;
}
.error {
  color: #b91c1c;
}
.muted {
  color: #64748b;
}
</style>
