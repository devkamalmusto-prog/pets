<script setup lang="ts">
import { encode } from 'uqr'

const props = defineProps<{ value: string }>()

const code = computed(() => {
  const { data, size } = encode(props.value, { ecc: 'Q', border: 0 })
  return { size, path: data.flatMap((row, y) => row.map((on, x) => on ? `M${x} ${y}h1v1h-1z` : '')).join('') }
})
</script>

<template>
  <svg
    :viewBox="`0 0 ${code.size} ${code.size}`"
    shape-rendering="crispEdges"
    role="img"
    aria-label="QR"
  >
    <path
      :d="code.path"
      fill="currentColor"
    />
  </svg>
</template>
