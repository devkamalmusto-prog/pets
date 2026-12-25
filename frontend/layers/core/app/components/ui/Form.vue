<script setup lang="ts">
import type { Form } from '../../composables/useForm'

/** Hands the form to every input inside it, so inputs need only a name. */
const props = defineProps<{ form: Form }>()
defineEmits<{ submit: [] }>()
provide(FORM, props.form)
</script>

<template>
  <form
    novalidate
    class="flex flex-col gap-4"
    @submit.prevent="$emit('submit')"
  >
    <slot />
  </form>
</template>
