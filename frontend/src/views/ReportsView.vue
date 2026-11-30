<script setup>
import { ref, onMounted } from 'vue';
import api, { errorMessage } from '../services/api';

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
  loading.value = true;
  errorMsg.value = '';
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
  <div>
    <h2>Laporan Ringkas Transaksi</h2>

    <div class="filter-bar">
      <label>
        Dari Tanggal:
        <input v-model="startDate" type="date" />
      </label>
      <label>
        Sampai Tanggal:
        <input v-model="endDate" type="date" />
      </label>
      <button type="button" :disabled="loading" @click="fetchReport">Filter</button>
      <button type="button" :disabled="loading" @click="resetFilter">Reset</button>
    </div>

    <p v-if="errorMsg" class="error" role="alert">{{ errorMsg }}</p>

    <div class="summary-grid">
      <div class="summary-card">
        <span>Total Transaksi</span>
        <strong>{{ summary.total_transactions }}</strong>
      </div>
      <div class="summary-card">
        <span>Total Omzet</span>
        <strong>Rp {{ Number(summary.total_revenue).toLocaleString('id-ID') }}</strong>
      </div>
    </div>

    <p v-if="loading" class="muted" role="status">Memuat data...</p>
    <table v-else>
      <thead>
        <tr>
          <th scope="col">Invoice</th>
          <th scope="col">Tanggal</th>
          <th scope="col">Kasir</th>
          <th scope="col">Item Terjual</th>
          <th scope="col">Total</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="trx in transactions" :key="trx.id">
          <td>{{ trx.invoice_number }}</td>
          <td>{{ new Date(trx.created_at).toLocaleString('id-ID') }}</td>
          <td>{{ trx.cashier?.name || '-' }}</td>
          <td>
            <ul class="item-list">
              <li v-for="item in trx.items" :key="item.id">
                {{ item.product?.name }} ({{ item.quantity }} × Rp
                {{ Number(item.unit_price).toLocaleString('id-ID') }})
              </li>
            </ul>
          </td>
          <td>Rp {{ Number(trx.total_amount).toLocaleString('id-ID') }}</td>
        </tr>
        <tr v-if="transactions.length === 0">
          <td colspan="5">Belum ada data transaksi pada rentang tanggal ini.</td>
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
.summary-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 12px;
  margin-bottom: 18px;
}
.summary-card {
  border: 1px solid #cbd5e1;
  border-radius: 6px;
  padding: 12px 16px;
  display: flex;
  flex-direction: column;
  gap: 6px;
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
  vertical-align: top;
}
.item-list {
  margin: 0;
  padding-left: 16px;
}
.error {
  color: #b91c1c;
}
.muted {
  color: #64748b;
}
</style>
