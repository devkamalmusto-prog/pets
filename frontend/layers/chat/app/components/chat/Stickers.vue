<script setup lang="ts">
import type { Sticker } from '#layers/core/shared/types/chat'

/** The sticker packs the team prepared, one animal at a time. */
defineEmits<{ pick: [sticker: Sticker] }>()
const packs = useQuery(() => chatApi.stickers, { client: true })
const chosen = ref<string | null>(null)
const open = computed(() => packs.data.value?.find(pack => pack.id === chosen.value) ?? packs.data.value?.[0])
</script>

<template>
  <div class="flex animate-up flex-col gap-2">
    <UiAsync
      :loading="packs.loading.value"
      :error="packs.error.value"
      :empty="packs.data.value?.length === 0"
      icon="sticker"
      :title="$t('chat.no_stickers')"
      :rows="1"
      @retry="packs.refresh"
    >
      <div
        role="tablist"
        :aria-label="$t('chat.stickers')"
        class="no-bar flex gap-1 overflow-x-auto"
      >
        <button
          v-for="pack in packs.data.value"
          :key="pack.id"
          type="button"
          role="tab"
          :aria-selected="pack.id === open?.id"
          class="flex min-h-12 shrink-0 items-center gap-2 rounded-xl px-3 font-bold text-mute aria-selected:bg-well aria-selected:text-brand"
          @click="chosen = pack.id"
        >
          <UiIcon
            :name="pack.icon"
            :size="28"
          />
          {{ pack.name }}
        </button>
      </div>
      <div class="grid max-h-60 grid-cols-4 gap-1.5 overflow-y-auto sm:grid-cols-6 md:grid-cols-8">
        <button
          v-for="sticker in open?.stickers"
          :key="sticker.id"
          type="button"
          class="rounded-xl p-1.5 hover:bg-well"
          :aria-label="sticker.name"
          @click="$emit('pick', sticker)"
        >
          <img
            :src="sticker.picture?.thumb_url ?? sticker.picture?.url"
            alt=""
            width="80"
            height="80"
            loading="lazy"
            class="aspect-square w-full object-contain"
          >
        </button>
      </div>
    </UiAsync>
  </div>
</template>
