<script setup lang="ts">
import type { Conversation } from '#layers/core/shared/types/chat'

const props = defineProps<{ base: string, open: string, place?: string }>()
const { t } = useI18n()
const { ago } = useFormat()
const { me } = useSession()
const live = useLive()
const SHOW = [['all', 'messages-square'], ['unread', 'message-circle-heart']] as const
/** Kept here and not in the address, so opening a conversation does not reset them. */
const show = ref<'all' | 'unread'>('all')
const filters = reactive({ q: '' })
const tabs = computed(() => SHOW.map(([key, icon]) => ({ key, icon, label: t(`chat.${key}`) })))
const list = useList(() => chatApi.all, {
  client: true,
  query: () => ({ ...filters, status: show.value === 'unread' ? 'unread' : undefined, place: props.place, per_page: 20 }),
})

const words = ({ last }: Conversation) => !last ? '' : last.sender.id === me.value?.id ? t('chat.you', { text: inOneLine(last, t) }) : inOneLine(last, t)

live.on('message', () => void list.refresh())
live.on('message_removed', () => void list.refresh())
watch(() => props.open, () => void list.refresh())
</script>

<template>
  <aside class="flex min-h-0 flex-col gap-3">
    <UiPageHead
      :title="$t('chat.title')"
      icon="messages-square"
    >
      <UiButton
        v-if="!place"
        to="/app/people"
        icon="user-plus"
        :label="$t('chat.new')"
      />
    </UiPageHead>
    <UiTabs
      v-model="show"
      :tabs="tabs"
      :label="$t('chat.title')"
    />
    <UiFilters
      :filters="filters"
      :active="0"
      :placeholder="$t('chat.search')"
    />
    <div class="min-h-0 flex-1 md:overflow-y-auto md:rounded-panel md:bg-card md:p-2 md:line-inset">
      <UiAsync
        :loading="list.loading.value"
        :error="list.error.value"
        :empty="list.empty.value"
        icon="message-circle"
        :title="$t(show === 'unread' ? 'chat.none_unread' : 'chat.none')"
        :body="$t(show === 'unread' ? 'chat.none_unread_body' : 'chat.none_body')"
        :rows="6"
        @retry="list.refresh"
      >
        <ul class="flex flex-col gap-1.5 md:gap-0.5">
          <li
            v-for="row in list.items.value"
            :key="row.id"
          >
            <UiLink
              :to="`${base}/${row.id}`"
              :aria-current="row.id === open ? 'page' : undefined"
              class="flex items-center gap-3 rounded-tile bg-card p-3 hover:bg-well aria-[current=page]:bg-well max-md:line-inset"
            >
              <UiAvatar
                :media="row.picture"
                :name="row.name"
                :icon="row.icon"
                :size="54"
              />
              <span class="min-w-0 flex-1">
                <span class="flex items-baseline justify-between gap-2">
                  <b class="truncate text-[1.0625rem]">{{ row.name }}</b>
                  <small
                    v-if="row.last_at"
                    class="shrink-0 text-mute"
                  >{{ ago(row.last_at) }}</small>
                </span>
                <span class="flex items-center gap-1.5">
                  <span
                    class="min-w-0 flex-1 truncate text-[0.9375rem]"
                    :class="row.unread ? 'font-bold text-ink' : 'text-mute'"
                    dir="auto"
                  >{{ words(row) }}</span>
                  <UiIcon
                    v-if="row.muted"
                    name="bell-off"
                    :size="18"
                    class="text-hint"
                  />
                  <span
                    v-if="row.unread"
                    class="grid h-6 min-w-6 place-items-center rounded-full bg-red px-1.5 text-sm font-bold text-white"
                  >{{ row.unread }}</span>
                </span>
                <small
                  v-if="row.as_place && !place"
                  class="text-brand-2"
                >{{ $t('chat.as', { name: row.as_place.name }) }}</small>
              </span>
            </UiLink>
          </li>
        </ul>
        <UiPager
          :pager="list.pager"
          class="mt-3"
        />
      </UiAsync>
    </div>
  </aside>
</template>
