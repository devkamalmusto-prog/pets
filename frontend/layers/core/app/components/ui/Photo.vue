<script setup lang="ts">
import type { Media } from '#layers/core/shared/types/api'
import type { FieldProps } from '../../composables/useField'
import type { Collection } from '../../composables/useUpload'

/** One picture. It is shrunk, sent at once, and the form keeps only its id. */
const props = withDefaults(defineProps<FieldProps & { collection: Collection, current?: Media | null, wide?: boolean }>(), { icon: 'camera' })
const emit = defineEmits<{ 'update:modelValue': [value: string | null], 'picked': [media: Media | null] }>()
const { id, value, state, message, required, inForm } = useField<string | null>(props, emit)
const { upload, uploading } = useUpload(() => props.collection)

const media = shallowRef<Media | null>(props.current ?? null)
watch(() => props.current, now => media.value = now ?? null)

async function choose(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  const sent = file && await upload(file)
  if (!sent) return
  media.value = sent
  value.value = sent.id
  emit('picked', sent)
}

function remove() {
  media.value = null
  value.value = null
  emit('picked', null)
}
</script>

<template>
  <UiField
    :for="id"
    bare
    v-bind="{ label, state, message, required, inForm }"
  >
    <div class="flex items-center gap-4">
      <label
        class="relative grid cursor-pointer place-items-center overflow-hidden rounded-tile border-2 border-dashed border-edge bg-page text-brand focus-within:outline-3 focus-within:outline-mint hover:border-brand"
        :class="wide ? 'h-32 min-w-0 flex-1' : 'size-32 shrink-0'"
      >
        <img
          v-if="media"
          :src="media.thumb_url ?? media.url"
          alt=""
          class="absolute inset-0 size-full"
        >
        <span
          class="z-1 grid place-items-center gap-1 text-sm font-bold"
          :class="{ 'rounded-xl bg-card/90 p-2': media }"
        >
          <UiIcon
            :name="uploading ? 'loader-circle' : icon"
            :size="media ? 26 : 44"
            :class="{ 'animate-spin': uploading }"
          />
          <template v-if="!media">{{ $t('form.add_photo') }}</template>
        </span>
        <input
          :id="id"
          type="file"
          accept="image/jpeg,image/png,image/webp"
          class="absolute inset-0 size-full cursor-pointer opacity-0"
          :disabled="uploading"
          @change="choose"
        >
      </label>
      <UiButton
        v-if="media"
        tone="ghost"
        icon="trash-2"
        class="shrink-0 text-red"
        :label="$t('form.remove_photo')"
        @click="remove"
      />
    </div>
  </UiField>
</template>
