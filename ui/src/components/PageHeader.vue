<template>
  <div class="flex items-center justify-between px-6 py-4 border-b border-border bg-card">
    <div>
      <h1 class="text-xl font-semibold text-foreground">
        {{ title }}
      </h1>
      <p v-if="description" class="text-sm text-muted-foreground mt-0.5">
        {{ description }}
      </p>
    </div>
    <div v-if="$slots.actions" class="flex items-center gap-2">
      <slot name="actions" />
    </div>
  </div>
</template>

<script setup>
defineProps({
  title: {
    type: String,
    required: true,
  },
  description: {
    type: String,
    default: '',
  },
});
</script>
