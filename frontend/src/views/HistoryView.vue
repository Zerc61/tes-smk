<script setup>
import { computed, onMounted, ref } from 'vue';
import PageHeader from '../components/PageHeader.vue';
import ReceiptModal from '../components/ReceiptModal.vue';
import api, { errorMessage } from '../services/api';

const transactions = ref([]);
const summary = ref({
  total_transactions: 0,
  total_revenue: 0,
});
const loading = ref(false);
const errorMsg = ref('');
const selectedTransaction = ref(null);
const showReceipt = ref(false);

const loadHistory = async () => {
  loading.value = true;
  errorMsg.value = '';

  try {
    const { data } = await api.get('/transactions/history');
    transactions.value = data.data;
    summary.value = data.summary;
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal memuat riwayat transaksi.');
  } finally {
    loading.value = false;
  }
};

const formatRupiah = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;

const formatDate = (value) =>
  new Date(value).toLocaleString('id-ID', {
    dateStyle: 'medium',
    timeStyle: 'short',
  });

const itemCount = (transaction) =>
  transaction.items.reduce((sum, item) => sum + Number(item.quantity || 0), 0);

const openReceipt = (transaction) => {
  selectedTransaction.value = transaction;
  showReceipt.value = true;
};

const closeReceipt = () => {
  showReceipt.value = false;
};

const latestTransaction = computed(() => transactions.value[0] || null);

onMounted(loadHistory);
</script>

<template>
  <main class="page">
    <PageHeader
      title="Riwayat transaksi"
      subtitle="Transaksi yang pernah kamu proses sebagai kasir."
    />

    <div v-if="errorMsg" class="alert alert-error" role="alert">
      <span class="material-symbols-outlined" aria-hidden="true">error</span>
      <span>{{ errorMsg }}</span>
    </div>

    <section class="stat-strip" aria-label="Ringkasan transaksi kasir">
      <article class="stat stat--lead">
        <span class="stat-label">Total penjualan</span>
        <strong class="stat-value">{{ formatRupiah(summary.total_revenue) }}</strong>
        <span class="stat-meta">Dari transaksi yang kamu proses</span>
      </article>
      <article class="stat">
        <span class="stat-label">Transaksi saya</span>
        <strong class="stat-value">{{ summary.total_transactions }}</strong>
        <span class="stat-meta">Tersimpan di riwayat</span>
      </article>
    </section>

    <p v-if="latestTransaction" class="notice">
      <span class="material-symbols-outlined" aria-hidden="true">history</span>
      <span>
        Transaksi terakhir <strong>{{ latestTransaction.invoice_number }}</strong> pada
        {{ formatDate(latestTransaction.created_at) }}.
      </span>
    </p>

    <section class="table-card">
      <div class="table-toolbar">
        <div>
          <h2 class="table-title">Daftar transaksi</h2>
          <p class="table-meta">Klik transaksi untuk membuka dan mencetak struk.</p>
        </div>
      </div>

      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Invoice</th>
              <th scope="col">Waktu</th>
              <th scope="col" class="text-right">Item</th>
              <th scope="col" class="text-right">Total</th>
              <th scope="col" class="text-right">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="trx in transactions"
              :key="trx.id"
              class="row-clickable"
              @click="openReceipt(trx)"
            >
              <td class="cell-mono">{{ trx.invoice_number }}</td>
              <td class="cell-muted tabular-nums">{{ formatDate(trx.created_at) }}</td>
              <td class="text-right tabular-nums">{{ itemCount(trx) }} item</td>
              <td class="text-right cell-title tabular-nums">
                {{ formatRupiah(trx.total_amount) }}
              </td>
              <td>
                <div class="action-group">
                  <button
                    type="button"
                    class="btn btn-secondary btn-sm"
                    @click.stop="openReceipt(trx)"
                  >
                    <span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>
                    <span>Lihat struk</span>
                  </button>
                </div>
              </td>
            </tr>
            <tr v-if="!loading && transactions.length === 0">
              <td colspan="5" class="empty-state">
                Belum ada transaksi. Transaksi yang kamu buat akan muncul di sini.
              </td>
            </tr>
            <tr v-if="loading">
              <td colspan="5" class="loading-state">Memuat riwayat...</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <ReceiptModal :open="showReceipt" :transaction="selectedTransaction" @close="closeReceipt" />
  </main>
</template>
