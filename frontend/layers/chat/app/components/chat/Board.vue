<script setup lang="ts">
/** The list of conversations beside the open one. A phone shows one of them at a time. */
const props = defineProps<{ base: string, place?: string }>()
const route = useRoute()
const open = computed(() => String(route.params.chat ?? ''))
const { t } = useI18n()
usePageSeo(() => ({ title: t('chat.title'), hidden: true }))
</script>

<template>
  <div class="flex min-h-0 flex-1 flex-col gap-4 md:grid md:h-[calc(100dvh-8.5rem)] md:flex-none md:grid-cols-[23rem_minmax(0,1fr)] md:gap-5">
    <ChatList
      v-bind="props"
      :open="open"
      :class="{ 'max-md:hidden': open }"
    />
    <section
      :key="open"
      class="flex min-h-0 flex-1 flex-col"
      :class="{ 'max-md:hidden': !open }"
    >
      <ChatRoom
        v-if="open"
        :id="open"
        :back="base"
      />
      <div
        v-else
        class="grid flex-1 place-items-center rounded-panel bg-card line-inset"
      >
        <UiEmpty
          icon="message-circle"
          :title="$t('chat.choose')"
          :body="$t('chat.choose_body')"
        />
      </div>
    </section>
  </div>
</template>
