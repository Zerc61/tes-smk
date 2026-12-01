<script setup>
import { nextTick, ref, useId, watch } from 'vue';

const props = defineProps({
  open: {
    type: Boolean,
    default: false,
  },
  title: {
    type: String,
    required: true,
  },
  subtitle: {
    type: String,
    default: '',
  },
  wide: {
    type: Boolean,
    default: false,
  },
  closeDisabled: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['close']);
const titleId = useId();
const dialogRef = ref(null);
let previouslyFocused = null;

const requestClose = () => {
  if (!props.closeDisabled) {
    emit('close');
  }
};

const focusableElements = () =>
  Array.from(
    dialogRef.value?.querySelectorAll(
      'button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href], [tabindex]:not([tabindex="-1"])',
    ) || [],
  );

const handleKeydown = (event) => {
  if (event.key === 'Escape') {
    event.stopPropagation();
    requestClose();
    return;
  }

  if (event.key !== 'Tab') {
    return;
  }

  const elements = focusableElements();
  if (elements.length === 0) {
    event.preventDefault();
    return;
  }

  const first = elements[0];
  const last = elements[elements.length - 1];

  if (event.shiftKey && document.activeElement === first) {
    event.preventDefault();
    last.focus();
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault();
    first.focus();
  }
};

watch(
  () => props.open,
  async (isOpen) => {
    if (isOpen) {
      previouslyFocused = document.activeElement;
      await nextTick();
      const firstInput = dialogRef.value?.querySelector(
        'input:not([disabled]), select:not([disabled]), textarea:not([disabled])',
      );
      (firstInput || focusableElements()[0] || dialogRef.value)?.focus();
    } else {
      previouslyFocused?.focus?.();
      previouslyFocused = null;
    }
  },
);
</script>

<template>
  <Teleport to="body">
    <div v-if="open" class="modal-backdrop" @click.self="requestClose">
      <div
        ref="dialogRef"
        class="modal-card"
        :class="{ 'modal-card--wide': wide }"
        role="dialog"
        aria-modal="true"
        :aria-labelledby="titleId"
        tabindex="-1"
        @keydown="handleKeydown"
      >
        <header class="modal-header">
          <div>
            <h2 :id="titleId" class="modal-title">{{ title }}</h2>
            <p v-if="subtitle" class="modal-subtitle">{{ subtitle }}</p>
          </div>
          <button
            type="button"
            class="btn btn-secondary btn-icon"
            aria-label="Tutup dialog"
            :disabled="closeDisabled"
            @click="requestClose"
          >
            <span class="material-symbols-outlined" aria-hidden="true">close</span>
          </button>
        </header>

        <slot />

        <footer v-if="$slots.footer" class="modal-actions">
          <slot name="footer" />
        </footer>
      </div>
    </div>
  </Teleport>
</template>
