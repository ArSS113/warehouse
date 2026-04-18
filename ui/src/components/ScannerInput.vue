<template>
  <div class="wh-relative">
    <!-- Scanner Input -->
    <input
      ref="scannerInput"
      v-model="inputValue"
      @keydown="handleKeyDown"
      @keyup="handleKeyUp"
      @focus="onFocus"
      @blur="onBlur"
      type="text"
      :placeholder="placeholder"
      :disabled="disabled || isScanning"
      class="wh-w-full wh-px-4 wh-py-3 wh-text-lg wh-border-2 wh-border-gray-300 wh-rounded-lg
             wh-focus:wh-ring-2 wh-focus:wh-ring-warehouse-500 wh-focus:wh-border-warehouse-600
             wh-transition-all wh-duration-200 wh-font-mono
             disabled:wh-bg-gray-100 disabled:wh-cursor-not-allowed"
      autocomplete="off"
      autocapitalize="off"
      spellcheck="false"
    />

    <!-- Status Indicator -->
    <div
      v-if="lastScan"
      class="wh-absolute wh-right-3 wh-top-1/2 wh--translate-y-1/2"
    >
      <!-- Success -->
      <div
        v-if="lastScan.success"
        class="wh-w-8 wh-h-8 wh-rounded-full wh-bg-green-500 wh-flex wh-items-center wh-justify-center
               wh-animate-ping"
      >
        <svg class="wh-w-5 wh-h-5 wh-text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
        </svg>
      </div>

      <!-- Error -->
      <div
        v-else
        class="wh-w-8 wh-h-8 wh-rounded-full wh-bg-red-500 wh-flex wh-items-center wh-justify-center
               wh-animate-ping"
      >
        <svg class="wh-w-5 wh-h-5 wh-text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </div>
    </div>

    <!-- Scanning Indicator -->
    <div
      v-if="isScanning"
      class="wh-absolute wh-left-3 wh-top-1/2 wh--translate-y-1/2"
    >
      <div class="wh-w-6 wh-h-6 wh-border-2 wh-border-warehouse-500 wh-border-t-transparent wh-rounded-full wh-animate-spin" />
    </div>
  </div>

  <!-- Error Message -->
  <div
    v-if="lastScan && !lastScan.success"
    class="wh-mt-2 wh-px-3 wh-py-2 wh-bg-red-50 wh-border wh-border-red-200 wh-rounded wh-text-red-700 wh-text-sm"
  >
    {{ lastScan.error }}
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { useScanStore } from '@/stores/scanStore';

const props = defineProps({
  placeholder: {
    type: String,
    default: 'Сканируйте штрих-код...',
  },
  disabled: {
    type: Boolean,
    default: false,
  },
  boxId: {
    type: Number,
    required: true,
  },
  autoFocus: {
    type: Boolean,
    default: true,
  },
});

const emit = defineEmits(['scanned', 'error', 'enter']);

const scanStore = useScanStore();
const scannerInput = ref(null);
const inputValue = ref('');
const isFocused = ref(false);

// HID scanner buffer
let buffer = '';
let lastKeyTime = 0;
const HID_TIME_THRESHOLD = 50; // ms between keypresses (scanner is faster)

const isScanning = computed(() => scanStore.isScanning);
const lastScan = computed(() => scanStore.lastScan);

function handleKeyDown(e) {
  const now = Date.now();
  const timeDiff = now - lastKeyTime;
  lastKeyTime = now;

  // Enter key - submit barcode
  if (e.key === 'Enter') {
    e.preventDefault();
    if (buffer.trim()) {
      submitScan(buffer.trim());
      buffer = '';
      inputValue.value = '';
    }
    return;
  }

  // Detect HID scanner (fast keypresses)
  if (timeDiff < HID_TIME_THRESHOLD && timeDiff > 0) {
    // Scanner detected - buffer the input
    buffer += e.key;
    // Prevent default to avoid showing partial input
    e.preventDefault();
  }
}

function handleKeyUp(e) {
  // For manual typing, update buffer
  if (e.key !== 'Enter' && !e.ctrlKey && !e.altKey && !e.metaKey) {
    // Allow manual typing to show in input
  }
}

async function submitScan(barcode) {
  try {
    const result = await scanStore.processScan(barcode, props.boxId);
    emit('scanned', { barcode, result });
    inputValue.value = '';
    buffer = '';
  } catch (error) {
    emit('error', error);
  }
}

function onFocus() {
  isFocused.value = true;
  buffer = '';
  inputValue.value = '';
}

function onBlur() {
  isFocused.value = false;
  buffer = '';
  // Re-focus if auto-focus is enabled and not disabled
  if (props.autoFocus && !props.disabled) {
    setTimeout(() => {
      scannerInput.value?.focus();
    }, 100);
  }
}

// Auto-focus on mount
onMounted(() => {
  if (props.autoFocus && !props.disabled) {
    scannerInput.value?.focus();
  }
});

// Re-focus on box change
watch(() => props.boxId, () => {
  if (props.autoFocus) {
    setTimeout(() => {
      scannerInput.value?.focus();
    }, 100);
  }
});
</script>
