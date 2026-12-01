<script setup>
import { computed } from 'vue';

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  transaction: {
    type: Object,
    default: null,
  },
});

defineEmits(['close']);

const items = computed(() => props.transaction?.items || []);

const totalQuantity = computed(() =>
  items.value.reduce((sum, item) => sum + Number(item.quantity || 0), 0),
);

const formatRupiah = (value) => `Rp ${Number(value || 0).toLocaleString('id-ID')}`;

const formatDate = (value) => {
  if (!value) {
    return '-';
  }

  return new Date(value).toLocaleString('id-ID', {
    dateStyle: 'long',
    timeStyle: 'short',
  });
};

const printReceipt = () => {
  window.print();
};
</script>

<template>
  <Teleport to="body">
    <div
      v-if="open && transaction"
      class="modal-backdrop"
      role="dialog"
      aria-modal="true"
      aria-labelledby="receipt-title"
      @click.self="$emit('close')"
    >
      <div class="receipt-modal">
        <header class="receipt-toolbar no-print">
          <div>
            <h2 id="receipt-title" class="modal-title">Struk Transaksi</h2>
            <p class="modal-subtitle">Simpan atau cetak struk untuk pembeli.</p>
          </div>
          <div class="action-group">
            <button type="button" class="btn btn-secondary btn-sm" @click="printReceipt">
              <span class="material-symbols-outlined" aria-hidden="true">print</span>
              <span>Cetak</span>
            </button>
            <button
              type="button"
              class="btn btn-primary btn-sm"
              @click="$emit('close')"
            >
              Tutup
            </button>
          </div>
        </header>

        <div class="receipt-scroll">
          <article id="receipt-paper" class="receipt-paper">
            <header class="receipt-store">
              <h3>MINI POS</h3>
              <p>Toko Serba Ada</p>
              <p>Jl. Merdeka No. 10, Jakarta</p>
              <p>Telp. 0812-3456-7890</p>
            </header>

            <div class="receipt-rule"></div>

            <dl class="receipt-meta">
              <div>
                <dt>No. Invoice</dt>
                <dd>{{ transaction.invoice_number }}</dd>
              </div>
              <div>
                <dt>Tanggal</dt>
                <dd>{{ formatDate(transaction.created_at) }}</dd>
              </div>
              <div>
                <dt>Kasir</dt>
                <dd>{{ transaction.cashier?.name || '-' }}</dd>
              </div>
              <div>
                <dt>Pembayaran</dt>
                <dd>Tunai</dd>
              </div>
            </dl>

            <div class="receipt-rule"></div>

            <div class="receipt-items">
              <div
                v-for="item in items"
                :key="item.id"
                class="receipt-item"
              >
                <p class="receipt-item-name">{{ item.product?.name || 'Produk' }}</p>
                <div class="receipt-item-line">
                  <span>
                    {{ item.quantity }} x {{ formatRupiah(item.unit_price) }}
                  </span>
                  <span>{{ formatRupiah(item.subtotal) }}</span>
                </div>
              </div>
            </div>

            <div class="receipt-rule"></div>

            <div class="receipt-total-row">
              <span>Total Item</span>
              <span>{{ totalQuantity }} item</span>
            </div>
            <div class="receipt-total-row receipt-grand">
              <span>TOTAL</span>
              <span>{{ formatRupiah(transaction.total_amount) }}</span>
            </div>
            <div class="receipt-total-row">
              <span>Tunai</span>
              <span>{{ formatRupiah(transaction.total_amount) }}</span>
            </div>
            <div class="receipt-total-row">
              <span>Kembali</span>
              <span>{{ formatRupiah(0) }}</span>
            </div>

            <div class="receipt-rule"></div>

            <p class="receipt-thanks">Terima kasih telah berbelanja!</p>
            <p class="receipt-note">
              Barang yang sudah dibeli tidak dapat dikembalikan.
            </p>
            <p class="receipt-code">{{ transaction.invoice_number }}</p>
          </article>
        </div>
      </div>
    </div>
  </Teleport>
</template>
