<script setup lang="ts">
import type { Media } from '#layers/core/shared/types/api'
import type { FieldProps } from '../../composables/useField'
import type { Collection } from '../../composables/useUpload'

/** Several files: photos of a post, pages of a medical report. */
const props = withDefaults(defineProps<FieldProps & { collection: Collection, current?: Media[], max?: number, pdf?: boolean }>(), { max: 4 })
const emit = defineEmits<{ 'update:modelValue': [value: string[]] }>()
const { id, value, state, message, required, inForm } = useField<string[]>(props, emit)
const { upload, uploading } = useUpload(() => props.collection)

const files = shallowRef<Media[]>(props.current ?? [])
watch(value, now => !now?.length && files.value.length && (files.value = []))

function keep(next: Media[]) {
  files.value = next
  value.value = next.map(file => file.id)
}

async function choose(event: Event) {
  const input = event.target as HTMLInputElement
  const chosen = [...input.files ?? []].slice(0, props.max - files.value.length)
  input.value = ''
  for (const file of chosen) {
    const sent = await upload(file)
    if (sent) keep([...files.value, sent])
  }
}
</script>

<template>
  <UiField
    :for="id"
    bare
    v-bind="{ label, state, message, required, inForm }"
  >
    <div class="flex flex-wrap gap-2.5">
      <div
        v-for="file in files"
        :key="file.id"
        class="relative size-24 overflow-hidden rounded-2xl bg-page"
      >
        <img
          v-if="file.mime.startsWith('image/')"
          :src="file.thumb_url ?? file.url"
          alt=""
          class="size-full"
        >
        <span
          v-else
          class="grid size-full place-items-center text-brand"
        ><UiIcon
          name="file-text"
          :size="44"
        /></span>
        <button
          type="button"
          :aria-label="$t('form.remove_photo')"
          class="absolute end-1 top-1 grid size-9 place-items-center rounded-full bg-card/90 text-red"
          @click="keep(files.filter(one => one.id !== file.id))"
        >
          <UiIcon
            name="x"
            :size="20"
          />
        </button>
      </div>
      <label
        v-if="files.length < max"
        class="relative grid size-24 cursor-pointer place-items-center rounded-2xl border-2 border-dashed border-edge bg-page text-brand focus-within:outline-3 focus-within:outline-mint hover:border-brand"
      >
        <UiIcon
          :name="uploading ? 'loader-circle' : pdf ? 'paperclip' : 'image-plus'"
          :size="38"
          :class="{ 'animate-spin': uploading }"
        />
        <input
          :id="id"
          type="file"
          multiple
          :accept="pdf ? 'image/jpeg,image/png,image/webp,application/pdf' : 'image/jpeg,image/png,image/webp'"
          class="absolute inset-0 size-full cursor-pointer opacity-0"
          :disabled="uploading"
          :aria-label="label ?? $t('form.add_photo')"
          @change="choose"
        >
      </label>
    </div>
  </UiField>
</template>
