<script setup lang="ts">
import type { Media } from '#layers/core/shared/types/api'
import type { Sticker } from '#layers/core/shared/types/chat'
import type { Draft, Shown } from '../../composables/useChatRoom'

const MOST_PHOTOS = 6
const replyTo = defineModel<Shown | null>('replyTo', { required: true })
const emit = defineEmits<{ send: [draft: Draft], typing: [] }>()
const body = ref('')
const photos = shallowRef<Media[]>([])
const stickers = ref(false)
const { upload, uploading } = useUpload(() => 'chat')
const box = useTemplateRef('box')
const ready = computed(() => !uploading.value && (!!body.value.trim() || photos.value.length > 0))

watch(replyTo, row => row && box.value?.focus())

function send() {
  if (!ready.value) return
  emit('send', { body: body.value, photos: photos.value, replyTo: replyTo.value })
  body.value = ''
  photos.value = []
  replyTo.value = null
  box.value?.focus()
}
function stick(sticker: Sticker) {
  emit('send', { sticker, replyTo: replyTo.value })
  replyTo.value = null
  stickers.value = false
}
async function choose(event: Event) {
  const input = event.target as HTMLInputElement
  const files = [...input.files ?? []].slice(0, MOST_PHOTOS - photos.value.length)
  input.value = ''
  for (const file of files) {
    const sent = await upload(file)
    if (sent) photos.value = [...photos.value, sent]
  }
}
/** Enter sends where there is a keyboard. On a phone it starts a new line. */
function enter(event: KeyboardEvent) {
  if (event.shiftKey || event.isComposing || matchMedia('(pointer: coarse)').matches) return
  event.preventDefault()
  send()
}
</script>

<template>
  <form
    class="flex flex-col gap-2 border-t border-line p-2.5 pb-[max(0.625rem,env(safe-area-inset-bottom))] md:p-3.5"
    @submit.prevent="send"
  >
    <ChatStickers
      v-if="stickers"
      @pick="stick"
    />
    <div
      v-if="replyTo"
      class="flex items-center gap-2 rounded-xl border-s-4 border-brand bg-well py-1 ps-3"
    >
      <p class="min-w-0 flex-1">
        <b class="block text-sm">{{ replyTo.sender.name }}</b>
        <span
          class="block truncate text-[0.9375rem]"
          dir="auto"
        >{{ inOneLine(replyTo, $t) }}</span>
      </p>
      <UiButton
        tone="ghost"
        size="sm"
        icon="x"
        :label="$t('common.cancel')"
        @click="replyTo = null"
      />
    </div>
    <ul
      v-if="photos.length || uploading"
      class="flex gap-2"
    >
      <li
        v-for="photo in photos"
        :key="photo.id"
        class="relative"
      >
        <img
          :src="photo.thumb_url ?? photo.url"
          alt=""
          class="size-18 rounded-xl"
        >
        <button
          type="button"
          class="absolute -end-1.5 -top-1.5 grid size-8 place-items-center rounded-full bg-card shadow-pop"
          :aria-label="$t('form.remove_photo')"
          @click="photos = photos.filter(one => one.id !== photo.id)"
        >
          <UiIcon
            name="x"
            :size="18"
          />
        </button>
      </li>
      <li
        v-if="uploading"
        class="grid size-18 place-items-center rounded-xl bg-well text-brand"
      >
        <UiIcon
          name="loader-circle"
          :size="30"
          class="animate-spin"
        />
      </li>
    </ul>
    <div class="flex items-end gap-1.5">
      <UiButton
        tone="ghost"
        icon="sticker"
        :aria-pressed="stickers"
        :class="{ 'bg-well': stickers }"
        :label="$t('chat.stickers')"
        @click="stickers = !stickers"
      />
      <label class="grid size-12 shrink-0 place-items-center rounded-control text-brand hover:bg-well">
        <UiIcon
          name="image-plus"
          :size="27"
        />
        <input
          type="file"
          multiple
          accept="image/jpeg,image/png,image/webp"
          class="sr-only"
          :disabled="uploading || photos.length >= MOST_PHOTOS"
          :aria-label="$t('form.add_photo')"
          @change="choose"
        >
      </label>
      <textarea
        ref="box"
        v-model="body"
        rows="1"
        maxlength="2000"
        dir="auto"
        :placeholder="$t('chat.write')"
        :aria-label="$t('chat.write')"
        class="field-sizing-content max-h-36 min-h-12 min-w-0 flex-1 resize-none rounded-control bg-page px-4 py-3 outline-none line-inset placeholder:text-hint focus:shadow-[inset_0_0_0_2px_var(--color-brand)]"
        @input="emit('typing')"
        @keydown.enter="enter"
        @focus="stickers = false"
      />
      <UiButton
        type="submit"
        icon="send"
        class="rtl:[&_svg]:-scale-x-100"
        :disabled="!ready"
        :label="$t('common.send')"
      />
    </div>
  </form>
</template>
