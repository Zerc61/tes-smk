<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import api, { errorMessage } from '../services/api';

const products = ref([]);
const search = ref('');
const loading = ref(false);
const errorMsg = ref('');

let debounceTimer;
let latestRequest = 0;

const fetchStock = async () => {
  const requestId = ++latestRequest;
  loading.value = true;
  errorMsg.value = '';
  try {
    const { data } = await api.get('/products', {
      params: search.value ? { search: search.value } : {},
    });
    if (requestId === latestRequest) {
      products.value = data.data;
    }
  } catch (err) {
    if (requestId === latestRequest) {
      errorMsg.value = errorMessage(err, 'Gagal memuat daftar stok.');
    }
  } finally {
    if (requestId === latestRequest) {
      loading.value = false;
    }
  }
};

const onSearchInput = () => {
  window.clearTimeout(debounceTimer);
  debounceTimer = window.setTimeout(fetchStock, 300);
};

onMounted(fetchStock);
onUnmounted(() => window.clearTimeout(debounceTimer));
</script>

<template>
  <div>
    <h2>Daftar Stok Produk</h2>
    <p v-if="errorMsg" class="error" role="alert">{{ errorMsg }}</p>
    <p v-if="loading" class="muted" role="status">Memuat stok...</p>
    <div class="toolbar">
      <label for="stock-search">Cari nama atau SKU</label>
      <input
        id="stock-search"
        v-model="search"
        type="search"
        placeholder="Cari nama atau SKU..."
        @input="onSearchInput"
      />
    </div>

    <table>
      <thead>
        <tr>
          <th scope="col">SKU</th>
          <th scope="col">Nama Produk</th>
          <th scope="col">Kategori</th>
          <th scope="col">Harga Jual</th>
          <th scope="col">Stok Tersedia</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="prod in products" :key="prod.id">
          <td>{{ prod.sku }}</td>
          <td>{{ prod.name }}</td>
          <td>{{ prod.category?.name }}</td>
          <td>Rp {{ Number(prod.selling_price).toLocaleString('id-ID') }}</td>
          <td>{{ prod.stock }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<style scoped>
.toolbar {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 14px;
}
input {
  padding: 7px 10px;
  min-width: 240px;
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
.error {
  color: #b91c1c;
}
.muted {
  color: #64748b;
}
</style>
