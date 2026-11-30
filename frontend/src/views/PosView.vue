<script setup>
import { ref, computed, onMounted } from 'vue';
import api, { errorMessage } from '../services/api';
import { handleProductImageError, productImageUrl } from '../services/productImage';

const products = ref([]);
const cart = ref([]);
const search = ref('');
const activeCategory = ref('Semua');
const submitting = ref(false);
const loading = ref(false);
const message = ref('');
const errorMsg = ref('');
const lastInvoice = ref(null);

const fetchProducts = async ({ seedFirst = false } = {}) => {
  loading.value = true;
  errorMsg.value = '';
  try {
    const { data } = await api.get('/products');
    products.value = data.data;
    if (seedFirst && cart.value.length === 0 && products.value.length > 0) {
      cart.value = [{ product_id: products.value[0].id, quantity: 1 }];
    }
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
  if (row) {
    row.quantity += 1;
  }
};

const decreaseQty = (productId) => {
  const row = cart.value.find((item) => Number(item.product_id) === productId);
  if (row && row.quantity > 1) {
    row.quantity -= 1;
  }
};

const updateQty = (productId, event) => {
  const row = cart.value.find((item) => Number(item.product_id) === productId);
  const value = Math.max(1, parseInt(event.target.value, 10) || 1);
  if (row) {
    row.quantity = value;
  }
  event.target.value = value;
};

const resetCart = () => {
  cart.value = [];
  message.value = '';
  errorMsg.value = '';
  lastInvoice.value = null;
};

const submitTransaction = async () => {
  if (!canSubmit.value) {
    return;
  }

  message.value = '';
  errorMsg.value = '';
  lastInvoice.value = null;
  submitting.value = true;

  const items = cartItems.value.map((item) => ({
    product_id: item.product.id,
    quantity: item.quantity,
  }));

  try {
    const { data } = await api.post('/transactions', { items });
    message.value = data.message;
    lastInvoice.value = data.data;
    cart.value = [];
    await fetchProducts();
  } catch (err) {
    errorMsg.value = errorMessage(err, 'Transaksi gagal diproses.');
  } finally {
    submitting.value = false;
  }
};

onMounted(() => fetchProducts({ seedFirst: true }));
</script>

<template>
  <main class="pos-page">
    <section class="pos-catalog">
      <header class="pos-catalog-header">
        <div class="pos-catalog-title">
          <span class="material-symbols-outlined" aria-hidden="true">menu_book</span>
          <h1 class="page-title">Transaksi Kasir (Multi-Item)</h1>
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

      <div class="category-pills" role="tablist" aria-label="Filter Kategori">
        <button
          v-for="category in categories"
          :key="category"
          type="button"
          class="cat-pill"
          :class="{ 'is-active': activeCategory === category }"
          :aria-selected="activeCategory === category"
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
        <article v-for="product in filteredProducts" :key="product.id" class="product-card">
          <div class="product-image">
            <img
              class="product-photo"
              :src="productImageUrl(product)"
              :alt="product.name"
              loading="lazy"
              @error="handleProductImageError"
            />
            <span class="stock-chip">Stok: {{ product.stock }}</span>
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
              :disabled="submitting"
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
          <span class="material-symbols-outlined" aria-hidden="true">receipt_long</span>
          <span>Keranjang</span>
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
        <span>
          {{ message }}
          <strong v-if="lastInvoice?.invoice_number">
            — {{ lastInvoice.invoice_number }}
          </strong>
        </span>
      </div>

      <div v-if="errorMsg && cartItems.length" class="alert alert-error" role="alert">
        <span class="material-symbols-outlined" aria-hidden="true">error</span>
        <span>{{ errorMsg }}</span>
      </div>

      <div class="cart-items">
        <div v-if="cartItems.length === 0" class="cart-empty">
          Keranjang masih kosong. Pilih produk di sebelah kiri.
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
              Rp {{ item.unitPrice.toLocaleString('id-ID') }} · Stok: {{ item.product.stock }}
            </p>
            <div class="cart-item-bottom">
              <span class="cart-subtotal">
                Rp {{ item.subtotal.toLocaleString('id-ID') }}
              </span>
              <div class="qty-control">
                <button
                  type="button"
                  class="qty-btn"
                  aria-label="Kurangi jumlah"
                  :disabled="submitting || item.quantity <= 1"
                  @click="decreaseQty(item.product.id)"
                >
                  <span class="material-symbols-outlined" aria-hidden="true">remove</span>
                </button>
                <input
                  class="qty-input"
                  type="number"
                  min="1"
                  :value="item.quantity"
                  :aria-label="`Jumlah ${item.product.name}`"
                  :disabled="submitting"
                  @change="updateQty(item.product.id, $event)"
                />
                <button
                  type="button"
                  class="qty-btn"
                  aria-label="Tambah jumlah"
                  :disabled="submitting"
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
          class="btn btn-accent"
          :disabled="!canSubmit"
          @click="submitTransaction"
        >
          {{ submitting ? 'Menyimpan...' : 'Simpan Transaksi' }}
        </button>
      </footer>
    </aside>
  </main>
</template>
