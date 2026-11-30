<script setup>
import { ref, onMounted } from 'vue';
import api, { errorMessage } from '../services/api';
import { handleProductImageError, productImageUrl } from '../services/productImage';

const startDate = ref('');
const endDate = ref('');
const transactions = ref([]);
const summary = ref({
  total_transactions: 0,
  total_revenue: 0,
});
const loading = ref(false);
const errorMsg = ref('');

const fetchReport = async () => {
  errorMsg.value = '';

  if (startDate.value && endDate.value && endDate.value < startDate.value) {
    errorMsg.value = 'Tanggal akhir tidak boleh sebelum tanggal awal.';
    return;
  }

  loading.value = true;
  try {
    const params = {};
    if (startDate.value) {
      params.start_date = startDate.value;
    }
    if (endDate.value) {
      params.end_date = endDate.value;
    }

    const { data } = await api.get('/transactions', { params });
    transactions.value = data.data;
    summary.value = data.summary;
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal memuat laporan transaksi.');
  } finally {
    loading.value = false;
  }
};

const resetFilter = () => {
  startDate.value = '';
  endDate.value = '';
  fetchReport();
};

onMounted(fetchReport);
</script>

<template>
  <main class="page">
    <header>
      <h1 class="page-title">Laporan Ringkas Transaksi</h1>
      <p class="page-subtitle">Rekap transaksi dan total omzet berdasarkan rentang tanggal.</p>
    </header>

    <section class="section-card">
      <form class="form-row" @submit.prevent="fetchReport">
        <label class="field field--grow">
          <span class="field-label">Dari Tanggal</span>
          <input v-model="startDate" class="input" type="date" />
        </label>
        <label class="field field--grow">
          <span class="field-label">Sampai Tanggal</span>
          <input v-model="endDate" class="input" type="date" />
        </label>
        <div class="action-group">
          <button type="submit" class="btn btn-primary" :disabled="loading">Filter</button>
          <button type="button" class="btn btn-secondary" :disabled="loading" @click="resetFilter">
            Reset
          </button>
        </div>
      </form>
    </section>

    <div v-if="errorMsg" class="alert alert-error" role="alert">
      <span class="material-symbols-outlined" aria-hidden="true">error</span>
      <span>{{ errorMsg }}</span>
    </div>

    <section class="summary-grid">
      <article class="summary-card">
        <span class="summary-label">Total Transaksi</span>
        <strong class="summary-value">{{ summary.total_transactions }}</strong>
      </article>
      <article class="summary-card">
        <span class="summary-label">Total Omzet</span>
        <strong class="summary-value">
          Rp {{ Number(summary.total_revenue).toLocaleString('id-ID') }}
        </strong>
      </article>
    </section>

    <p v-if="loading" class="loading-state" role="status">Memuat data...</p>

    <div class="table-card">
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Invoice</th>
              <th scope="col">Tanggal</th>
              <th scope="col">Kasir</th>
              <th scope="col">Item Terjual</th>
              <th scope="col" class="text-right">Total</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="trx in transactions" :key="trx.id">
              <td class="cell-mono">{{ trx.invoice_number }}</td>
              <td class="cell-muted tabular-nums">
                {{ new Date(trx.created_at).toLocaleString('id-ID') }}
              </td>
              <td>{{ trx.cashier?.name || '-' }}</td>
              <td>
                <ul class="item-list tabular-nums">
                  <li v-for="item in trx.items" :key="item.id" class="item-with-photo">
                    <img
                      class="table-photo"
                      :src="productImageUrl(item.product)"
                      :alt="item.product?.name || 'Produk'"
                      loading="lazy"
                      @error="handleProductImageError"
                    />
                    <span>
                      {{ item.product?.name }} ({{ item.quantity }} × Rp
                      {{ Number(item.unit_price).toLocaleString('id-ID') }})
                    </span>
                  </li>
                </ul>
              </td>
              <td class="text-right cell-title tabular-nums">
                Rp {{ Number(trx.total_amount).toLocaleString('id-ID') }}
              </td>
            </tr>
            <tr v-if="!loading && transactions.length === 0">
              <td colspan="5" class="empty-state">
                Belum ada data transaksi pada rentang tanggal ini.
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</template>
