<script setup>
import { onMounted, ref } from 'vue';
import PageHeader from '../components/PageHeader.vue';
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

const formatRupiah = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;

onMounted(fetchReport);
</script>

<template>
  <main class="page">
    <PageHeader
      title="Laporan transaksi"
      subtitle="Rekap transaksi dan omzet berdasarkan rentang tanggal."
    />

    <form class="filter-bar filter-bar--report" @submit.prevent="fetchReport">
      <label class="field">
        <span class="field-label">Dari tanggal</span>
        <input v-model="startDate" class="input" type="date" />
      </label>
      <label class="field">
        <span class="field-label">Sampai tanggal</span>
        <input v-model="endDate" class="input" type="date" />
      </label>
      <div class="action-group filter-actions">
        <button type="submit" class="btn btn-primary" :disabled="loading">Terapkan</button>
        <button type="button" class="btn btn-secondary" :disabled="loading" @click="resetFilter">
          Reset
        </button>
      </div>
    </form>

    <div v-if="errorMsg" class="alert alert-error" role="alert">
      <span class="material-symbols-outlined" aria-hidden="true">error</span>
      <span>{{ errorMsg }}</span>
    </div>

    <section class="stat-strip" aria-label="Ringkasan laporan">
      <article class="stat stat--lead">
        <span class="stat-label">Total omzet</span>
        <strong class="stat-value">{{ formatRupiah(summary.total_revenue) }}</strong>
        <span class="stat-meta">Sesuai rentang tanggal dipilih</span>
      </article>
      <article class="stat">
        <span class="stat-label">Total transaksi</span>
        <strong class="stat-value">{{ summary.total_transactions }}</strong>
        <span class="stat-meta">Transaksi tercatat</span>
      </article>
    </section>

    <section class="table-card">
      <div class="table-toolbar">
        <div>
          <h2 class="table-title">Rincian transaksi</h2>
          <p class="table-meta">{{ transactions.length }} transaksi ditampilkan</p>
        </div>
      </div>

      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Invoice</th>
              <th scope="col">Waktu</th>
              <th scope="col">Kasir</th>
              <th scope="col">Item terjual</th>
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
                      {{ item.product?.name }} ({{ item.quantity }} ×
                      {{ formatRupiah(item.unit_price) }})
                    </span>
                  </li>
                </ul>
              </td>
              <td class="text-right cell-title tabular-nums">
                {{ formatRupiah(trx.total_amount) }}
              </td>
            </tr>
            <tr v-if="!loading && transactions.length === 0">
              <td colspan="5" class="empty-state">
                Belum ada transaksi pada rentang tanggal ini.
              </td>
            </tr>
            <tr v-if="loading">
              <td colspan="5" class="loading-state">Memuat laporan...</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</template>
