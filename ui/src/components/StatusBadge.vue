<template>
  <span :class="['status-badge', badgeClass]">
    <span v-if="dot" :class="['w-1.5 h-1.5 rounded-full mr-1.5', dotClass]" />
    {{ label }}
  </span>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  status: {
    type: String,
    default: 'default', // success, warning, error, info, default, primary
  },
  label: {
    type: String,
    required: true,
  },
  dot: {
    type: Boolean,
    default: false,
  },
});

const badgeClass = computed(() => {
  const map = {
    success: 'status-badge-success',
    warning: 'status-badge-warning',
    error: 'status-badge-error',
    info: 'status-badge-info',
    default: 'status-badge-default',
    primary: 'status-badge-primary',
  };
  return map[props.status] || 'status-badge-default';
});

const dotClass = computed(() => {
  const map = {
    success: 'bg-success',
    warning: 'bg-warning',
    error: 'bg-destructive',
    info: 'bg-primary',
    default: 'bg-muted-foreground',
    primary: 'bg-primary',
  };
  return map[props.status] || 'bg-muted-foreground';
});
</script>
