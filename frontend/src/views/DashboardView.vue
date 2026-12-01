<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import PageHeader from '../components/PageHeader.vue';
import api, { errorMessage } from '../services/api';

const products = ref([]);
const categories = ref([]);
const transactions = ref([]);
const loading = ref(true);
const errorMsg = ref('');

const today = new Date().toDateString();

const todayLabel = new Intl.DateTimeFormat('id-ID', { dateStyle: 'full' }).format(new Date());

const lowStock = computed(() =>
  products.value
    .filter((product) => Number(product.stock) <= 5)
    .sort((a, b) => Number(a.stock) - Number(b.stock)),
);

const todayTransactions = computed(() =>
  transactions.value.filter((trx) => new Date(trx.created_at).toDateString() === today),
);

const todayRevenue = computed(() =>
  todayTransactions.value.reduce((total, trx) => total + Number(trx.total_amount), 0),
);

const recentTransactions = computed(() => transactions.value.slice(0, 5));

const quickLinks = [
  { to: '/stock', label: 'Daftar stok', desc: 'Cek ketersediaan dan harga jual.', icon: 'inventory_2' },
  { to: '/stock-logs', label: 'Kartu stok', desc: 'Telusuri mutasi stok masuk dan keluar.', icon: 'swap_vert' },
  { to: '/products', label: 'Produk', desc: 'Tambah dan perbarui data produk.', icon: 'package_2' },
  { to: '/categories', label: 'Kategori', desc: 'Kelola pengelompokan produk.', icon: 'category' },
  { to: '/reports', label: 'Laporan', desc: 'Rekap transaksi dan omzet.', icon: 'bar_chart' },
];

const formatRupiah = (value) => `Rp ${Number(value).toLocaleString('id-ID')}`;

const stockTone = (stock) => {
  if (Number(stock) === 0) {
    return 'badge-out';
  }
  if (Number(stock) <= 5) {
    return 'badge-warn';
  }
  return 'badge-in';
};

const fetchDashboard = async () => {
  loading.value = true;
  errorMsg.value = '';
  try {
    // shortcut: omzet dihitung dari seluruh transaksi; pindahkan ke endpoint ringkasan bila data transaksi sudah besar.
    const [productsResponse, categoriesResponse, transactionsResponse] = await Promise.all([
      api.get('/products'),
      api.get('/categories'),
      api.get('/transactions'),
    ]);
    products.value = productsResponse.data.data;
    categories.value = categoriesResponse.data.data;
    transactions.value = transactionsResponse.data.data;
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal memuat data dashboard.');
  } finally {
    loading.value = false;
  }
};

onMounted(fetchDashboard);
</script>

<template>
  <main class="page">
    <PageHeader title="Ringkasan toko" :subtitle="todayLabel">
      <template #actions>
        <RouterLink to="/reports" class="btn btn-secondary">
          <span class="material-symbols-outlined" aria-hidden="true">bar_chart</span>
          <span>Lihat laporan</span>
        </RouterLink>
      </template>
    </PageHeader>

    <div v-if="errorMsg" class="alert alert-error" role="alert">
      <span class="material-symbols-outlined" aria-hidden="true">error</span>
      <span>{{ errorMsg }}</span>
    </div>

    <p v-if="loading" class="loading-state" role="status">Memuat data dashboard...</p>

    <section class="stat-strip" aria-label="Ringkasan hari ini">
      <article class="stat stat--lead">
        <span class="stat-label">Omzet hari ini</span>
        <strong class="stat-value">{{ formatRupiah(todayRevenue) }}</strong>
        <span class="stat-meta">{{ todayTransactions.length }} transaksi tercatat</span>
      </article>
      <article class="stat">
        <span class="stat-label">Transaksi hari ini</span>
        <strong class="stat-value">{{ todayTransactions.length }}</strong>
        <span class="stat-meta">Sejak awal hari</span>
      </article>
      <article class="stat">
        <span class="stat-label">Produk aktif</span>
        <strong class="stat-value">{{ products.length }}</strong>
        <span class="stat-meta">{{ categories.length }} kategori</span>
      </article>
      <article class="stat">
        <span class="stat-label">Stok menipis</span>
        <strong class="stat-value">{{ lowStock.length }}</strong>
        <span class="stat-meta">Stok 5 atau kurang</span>
      </article>
    </section>

    <section class="dashboard-grid">
      <article class="section-card">
        <div class="panel-header">
          <div>
            <h2 class="section-title">Perlu perhatian</h2>
            <p class="panel-subtitle">Produk dengan stok 5 atau kurang.</p>
          </div>
          <RouterLink to="/stock" class="panel-link">Kelola stok</RouterLink>
        </div>

        <ul v-if="lowStock.length" class="attention-list">
          <li v-for="product in lowStock.slice(0, 6)" :key="product.id" class="attention-item">
            <div class="attention-main">
              <strong>{{ product.name }}</strong>
              <span>{{ product.sku }} · {{ product.category?.name || 'Tanpa kategori' }}</span>
            </div>
            <span class="badge" :class="stockTone(product.stock)">
              {{ product.stock }} tersisa
            </span>
          </li>
        </ul>
        <p v-else class="empty-state">
          Tidak ada stok menipis. Semua produk berada di atas batas aman.
        </p>
      </article>

      <article class="section-card">
        <div class="panel-header">
          <div>
            <h2 class="section-title">Akses cepat</h2>
            <p class="panel-subtitle">Menu yang paling sering dipakai admin.</p>
          </div>
        </div>

        <div class="quick-links">
          <RouterLink v-for="link in quickLinks" :key="link.to" :to="link.to" class="quick-link">
            <span class="quick-link-icon">
              <span class="material-symbols-outlined" aria-hidden="true">{{ link.icon }}</span>
            </span>
            <span class="quick-link-text">
              <strong>{{ link.label }}</strong>
              <span>{{ link.desc }}</span>
            </span>
            <span class="material-symbols-outlined quick-link-arrow" aria-hidden="true">
              arrow_forward
            </span>
          </RouterLink>
        </div>
      </article>
    </section>

    <section class="table-card">
      <div class="table-toolbar">
        <div>
          <h2 class="table-title">Transaksi terbaru</h2>
          <p class="table-meta">Lima transaksi terakhir dari seluruh kasir.</p>
        </div>
        <RouterLink to="/reports" class="panel-link">Semua transaksi</RouterLink>
      </div>
      <div class="table-scroll">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col">Invoice</th>
              <th scope="col">Kasir</th>
              <th scope="col">Waktu</th>
              <th scope="col" class="text-right">Total</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="trx in recentTransactions" :key="trx.id">
              <td class="cell-mono">{{ trx.invoice_number }}</td>
              <td>{{ trx.cashier?.name || '-' }}</td>
              <td class="cell-muted tabular-nums">
                {{ new Date(trx.created_at).toLocaleString('id-ID') }}
              </td>
              <td class="text-right cell-title tabular-nums">
                {{ formatRupiah(trx.total_amount) }}
              </td>
            </tr>
            <tr v-if="!loading && recentTransactions.length === 0">
              <td colspan="4" class="empty-state">Belum ada transaksi.</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </main>
</template>
