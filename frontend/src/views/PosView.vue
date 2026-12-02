<script setup>
import { ref, computed, onMounted } from 'vue';
import AppModal from '../components/AppModal.vue';
import api, { errorMessage } from '../services/api';
import ReceiptModal from '../components/ReceiptModal.vue';
import { handleProductImageError, productImageUrl } from '../services/productImage';

const products = ref([]);
const cart = ref([]);
const search = ref('');
const activeCategory = ref('Semua');
const submitting = ref(false);
const loading = ref(false);
const message = ref('');
const errorMsg = ref('');
const showConfirm = ref(false);
const showReceipt = ref(false);
const receiptTransaction = ref(null);

const fetchProducts = async () => {
  loading.value = true;
  errorMsg.value = '';
  try {
    const { data } = await api.get('/products');
    products.value = data.data;
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Gagal memuat daftar produk.');
  } finally {
    loading.value = false;
  }
};

const categories = computed(() => [
  'Semua',
  ...new Set(products.value.map((p) => p.category?.name).filter(Boolean)),
]);

const categoryCounts = computed(() => {
  const counts = { Semua: products.value.length };
  products.value.forEach((product) => {
    const category = product.category?.name;
    if (category) {
      counts[category] = (counts[category] || 0) + 1;
    }
  });
  return counts;
});

const normalizedSearch = computed(() => search.value.trim().toLowerCase());

const filteredProducts = computed(() =>
  products.value.filter((product) => {
    const matchesCategory =
      activeCategory.value === 'Semua' || product.category?.name === activeCategory.value;
    const matchesSearch =
      !normalizedSearch.value ||
      product.name.toLowerCase().includes(normalizedSearch.value) ||
      product.sku.toLowerCase().includes(normalizedSearch.value);
    return matchesCategory && matchesSearch;
  }),
);

const findProduct = (id) => products.value.find((product) => product.id === Number(id));

const cartQuantity = (productId) =>
  Number(cart.value.find((row) => Number(row.product_id) === Number(productId))?.quantity) || 0;

const remainingStock = (product) =>
  Math.max(0, Number(product.stock) - cartQuantity(product.id));

const isProductUnavailable = (product) => remainingStock(product) === 0;

const cartItems = computed(() =>
  cart.value
    .map((row) => {
      const product = findProduct(row.product_id);
      const quantity = Math.max(0, Number(row.quantity) || 0);
      const unitPrice = product ? Number(product.selling_price) : 0;
      return {
        ...row,
        product,
        quantity,
        unitPrice,
        subtotal: unitPrice * quantity,
        exceedsStock: product ? quantity > Number(product.stock) : false,
      };
    })
    .filter((item) => item.product),
);

const grandTotal = computed(() =>
  cartItems.value.reduce((sum, item) => sum + item.subtotal, 0),
);

const totalQuantity = computed(() =>
  cartItems.value.reduce((sum, item) => sum + item.quantity, 0),
);

const hasStockError = computed(() => cartItems.value.some((item) => item.exceedsStock));

const canSubmit = computed(
  () =>
    !submitting.value &&
    !loading.value &&
    cartItems.value.length > 0 &&
    !hasStockError.value,
);

const addProduct = (product) => {
  message.value = '';
  errorMsg.value = '';
  if (isProductUnavailable(product)) {
    return;
  }
  const existing = cart.value.find((row) => Number(row.product_id) === product.id);
  if (existing) {
    existing.quantity += 1;
  } else {
    cart.value.push({ product_id: product.id, quantity: 1 });
  }
};

const removeItem = (productId) => {
  cart.value = cart.value.filter((row) => Number(row.product_id) !== productId);
};

const increaseQty = (productId) => {
  const row = cart.value.find((item) => Number(item.product_id) === productId);
  const product = findProduct(productId);
  if (row && product && row.quantity < Number(product.stock)) {
    row.quantity += 1;
  }
};

const decreaseQty = (productId) => {
  const row = cart.value.find((item) => Number(item.product_id) === productId);
  if (row && row.quantity > 1) {
    row.quantity -= 1;
  }
};

const formatRupiah = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;

const resetCart = () => {
  cart.value = [];
  message.value = '';
  errorMsg.value = '';
};

const openConfirm = () => {
  if (!canSubmit.value) {
    return;
  }

  message.value = '';
  errorMsg.value = '';
  showConfirm.value = true;
};

const closeConfirm = () => {
  if (!submitting.value) {
    showConfirm.value = false;
  }
};

const submitTransaction = async () => {
  if (!canSubmit.value) {
    return;
  }

  showConfirm.value = false;
  message.value = '';
  errorMsg.value = '';
  submitting.value = true;

  const items = cartItems.value.map((item) => ({
    product_id: item.product.id,
    quantity: item.quantity,
  }));

  try {
    const { data } = await api.post('/transactions', { items });
    message.value = data.message;
    receiptTransaction.value = data.data;
    showReceipt.value = true;
    cart.value = [];
    await fetchProducts();
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Transaksi gagal diproses.');
  } finally {
    submitting.value = false;
  }
};

const closeReceipt = () => {
  showReceipt.value = false;
};

onMounted(fetchProducts);
</script>

<template>
  <main class="pos-page">
    <section class="pos-catalog">
      <header class="pos-catalog-header">
        <div class="page-heading">
          <h1 class="page-title">Kasir</h1>
          <p class="page-subtitle">Pilih produk, atur jumlah, lalu buat transaksi.</p>
        </div>
        <label class="search-wrap pos-search">
          <span class="material-symbols-outlined" aria-hidden="true">search</span>
          <input
            v-model="search"
            class="input input--search"
            type="search"
            placeholder="Cari nama atau SKU..."
            aria-label="Cari nama atau SKU"
          />
        </label>
      </header>

      <div class="category-pills" role="group" aria-label="Filter Kategori">
        <button
          v-for="category in categories"
          :key="category"
          type="button"
          class="cat-pill"
          :class="{ 'is-active': activeCategory === category }"
          :aria-pressed="activeCategory === category"
          @click="activeCategory = category"
        >
          <span>{{ category }}</span>
          <span class="cat-count">{{ categoryCounts[category] || 0 }}</span>
        </button>
      </div>

      <p v-if="loading" class="loading-state" role="status">Memuat produk...</p>

      <div v-if="errorMsg && !cartItems.length" class="alert alert-error" role="alert">
        <span class="material-symbols-outlined" aria-hidden="true">error</span>
        <span>{{ errorMsg }}</span>
      </div>

      <div v-if="!loading" class="product-grid">
        <article
          v-for="product in filteredProducts"
          :key="product.id"
          class="product-card"
          :class="{ 'is-unavailable': isProductUnavailable(product) }"
        >
          <div class="product-image">
            <img
              class="product-photo"
              :src="productImageUrl(product)"
              :alt="product.name"
              loading="lazy"
              @error="handleProductImageError"
            />
            <span
              class="stock-chip"
              :class="{
                'is-low': !isProductUnavailable(product) && Number(product.stock) <= 5,
                'is-out': isProductUnavailable(product),
              }"
            >
              {{ isProductUnavailable(product) ? 'Stok habis' : `Stok ${product.stock}` }}
            </span>
          </div>
          <div>
            <h2 class="product-name">{{ product.name }}</h2>
            <p class="product-sku">{{ product.sku }}</p>
          </div>
          <footer class="product-footer">
            <span class="product-price">
              Rp {{ Number(product.selling_price).toLocaleString('id-ID') }}
            </span>
            <button
              type="button"
              class="btn btn-primary btn-icon"
              :aria-label="`Tambah ${product.name}`"
              :disabled="submitting || isProductUnavailable(product)"
              @click="addProduct(product)"
            >
              <span class="material-symbols-outlined" aria-hidden="true">add</span>
            </button>
          </footer>
        </article>

        <div v-if="filteredProducts.length === 0" class="empty-state grid-span-all">
          Produk tidak ditemukan.
        </div>
      </div>
    </section>

    <aside class="cart-panel">
      <header class="cart-header">
        <h2 class="cart-title">
          <span>Keranjang</span>
          <span class="badge badge-muted">{{ totalQuantity }} item</span>
        </h2>
        <button
          type="button"
          class="btn btn-secondary btn-sm"
          :disabled="submitting || cartItems.length === 0"
          @click="resetCart"
        >
          <span class="material-symbols-outlined" aria-hidden="true">delete_sweep</span>
          <span>Reset</span>
        </button>
      </header>

      <div v-if="message" class="alert alert-success" role="status">
        <span class="material-symbols-outlined" aria-hidden="true">check_circle</span>
        <span>{{ message }}</span>
      </div>

      <div v-if="errorMsg && cartItems.length" class="alert alert-error" role="alert">
        <span class="material-symbols-outlined" aria-hidden="true">error</span>
        <span>{{ errorMsg }}</span>
      </div>

      <div class="cart-items">
        <div v-if="cartItems.length === 0" class="cart-empty">
          <span class="material-symbols-outlined" aria-hidden="true">shopping_bag</span>
          <strong>Keranjang masih kosong</strong>
          <p>Pilih produk di katalog untuk mulai membuat transaksi.</p>
        </div>

        <article v-for="item in cartItems" :key="item.product.id" class="cart-item">
          <img
            class="cart-photo"
            :src="productImageUrl(item.product)"
            :alt="item.product.name"
            loading="lazy"
            @error="handleProductImageError"
          />
          <div class="cart-item-body">
            <div class="cart-item-top">
              <p class="cart-item-name">{{ item.product.name }}</p>
              <button
                type="button"
                class="btn btn-danger btn-icon"
                :aria-label="`Hapus ${item.product.name}`"
                :disabled="submitting"
                @click="removeItem(item.product.id)"
              >
                <span class="material-symbols-outlined" aria-hidden="true">delete</span>
              </button>
            </div>
            <p class="cart-item-meta">
              Rp {{ item.unitPrice.toLocaleString('id-ID') }} ·
              {{ remainingStock(item.product) === 0 ? 'Stok habis' : `Sisa ${remainingStock(item.product)}` }}
            </p>
            <div class="cart-item-bottom">
              <span class="cart-subtotal">
                Rp {{ item.subtotal.toLocaleString('id-ID') }}
              </span>
              <div class="qty-control" role="group" :aria-label="`Jumlah ${item.product.name}`">
                <button
                  type="button"
                  class="qty-btn"
                  :aria-label="`Kurangi jumlah ${item.product.name}`"
                  :disabled="submitting || item.quantity <= 1"
                  @click="decreaseQty(item.product.id)"
                >
                  <span class="material-symbols-outlined" aria-hidden="true">remove</span>
                </button>
                <span class="qty-value" aria-live="polite">{{ item.quantity }}</span>
                <button
                  type="button"
                  class="qty-btn"
                  :aria-label="`Tambah jumlah ${item.product.name}`"
                  :disabled="submitting || item.quantity >= Number(item.product.stock)"
                  @click="increaseQty(item.product.id)"
                >
                  <span class="material-symbols-outlined" aria-hidden="true">add</span>
                </button>
              </div>
            </div>
            <p v-if="item.exceedsStock" class="stock-error">Melebihi stok!</p>
          </div>
        </article>
      </div>

      <footer class="cart-summary">
        <div class="summary-row">
          <span class="cell-muted">Jumlah Item</span>
          <span class="cell-title tabular-nums">{{ totalQuantity }} item</span>
        </div>
        <div class="summary-row summary-row--total">
          <span class="cell-title">Total Keseluruhan</span>
          <span class="summary-total">Rp {{ grandTotal.toLocaleString('id-ID') }}</span>
        </div>
        <button
          type="button"
          class="btn btn-primary"
          :disabled="!canSubmit"
          @click="openConfirm"
        >
          {{ submitting ? 'Membuat...' : 'Buat Transaksi' }}
        </button>
      </footer>
    </aside>

    <AppModal
      :open="showConfirm"
      title="Buat transaksi ini?"
      subtitle="Periksa kembali item dan total sebelum transaksi dibuat."
      :close-disabled="submitting"
      wide
      @close="closeConfirm"
    >
      <div class="modal-summary">
        <div v-for="item in cartItems" :key="item.product.id" class="modal-item-row">
          <span>
            {{ item.product.name }}
            <span class="cell-muted">× {{ item.quantity }}</span>
          </span>
          <span class="tabular-nums">{{ formatRupiah(item.subtotal) }}</span>
        </div>
      </div>

      <div class="summary-row">
        <span class="cell-muted">Jumlah item</span>
        <span class="cell-title tabular-nums">{{ totalQuantity }} item</span>
      </div>
      <div class="summary-row summary-row--total">
        <span class="cell-title">Total keseluruhan</span>
        <span class="summary-total">{{ formatRupiah(grandTotal) }}</span>
      </div>

      <template #footer>
        <button type="button" class="btn btn-secondary" :disabled="submitting" @click="closeConfirm">
          Batal
        </button>
        <button type="button" class="btn btn-primary" :disabled="submitting" @click="submitTransaction">
          {{ submitting ? 'Membuat...' : 'Ya, buat transaksi' }}
        </button>
      </template>
    </AppModal>

    <ReceiptModal
      :open="showReceipt"
      :transaction="receiptTransaction"
      @close="closeReceipt"
    />
  </main>
</template>
