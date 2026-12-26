<script setup lang="ts">
import type { Shown } from '../../composables/useChatRoom'

const props = defineProps<{ id: string, back: string }>()
const { t } = useI18n()
const { day, ago } = useFormat()
const localePath = useLocalePath()
const act = useAct()
const chats = useUnreadChats()
const chat = useChatRoom(props.id)
const { rows, typing, seenAt } = chat
const room = computed(() => chat.room.data.value)
const replyTo = shallowRef<Shown | null>(null)

/** The newest message stays in sight unless the reader went up to older ones. */
const scroller = useTemplateRef('scroller')
const atEnd = ref(true)
const look = () => {
  const box = scroller.value
  if (box) atEnd.value = box.scrollHeight - box.scrollTop - box.clientHeight < 120
}
const down = () => nextTick(() => scroller.value?.scrollTo({ top: scroller.value.scrollHeight }))
watch(() => rows.value.at(-1)?.key, () => (atEnd.value || rows.value.at(-1)?.state) && down())
watch(typing, on => on && atEnd.value && down())
/** Stickers, a picture or a keyboard leave less room. The newest message stays above them. */
watch(scroller, (box, _, stop) => {
  if (!box) return
  const size = new ResizeObserver(() => atEnd.value && box.scrollTo({ top: box.scrollHeight }))
  size.observe(box)
  stop(() => size.disconnect())
})

async function older() {
  const box = scroller.value!
  const before = box.scrollHeight - box.scrollTop
  await chat.more()
  await nextTick()
  box.scrollTop = box.scrollHeight - before
}

const days = computed(() => {
  const groups: { day: string, rows: Shown[] }[] = []
  for (const row of rows.value) {
    const on = dayOf(row.created_at)
    if (groups.at(-1)?.day === on) groups.at(-1)!.rows.push(row)
    else groups.push({ day: on, rows: [row] })
  }
  return groups
})
const lastMine = computed(() => rows.value.findLast(row => !row.state && chat.isMine(row)))
const wasSeen = computed(() => !!seenAt.value && !!lastMine.value && new Date(seenAt.value) >= new Date(lastMine.value.created_at))

async function leave() {
  void chats.load()
  await navigateTo(localePath(props.back))
}
const takeBack = (row: Shown) => act({ method: 'delete', to: chatApi.takeBack(row.id), ask: { title: t('chat.take_back_ask'), body: t('chat.take_back_body'), yes: t('chat.take_back'), icon: 'trash-2', tone: 'red' } }).then(done => done && chat.erase(row.id))
const mute = () => act({
  method: 'put',
  to: chatApi.one(props.id),
  body: { muted: !room.value!.muted },
  ask: { title: t(room.value!.muted ? 'chat.unmute_ask' : 'chat.mute_ask'), body: t(room.value!.muted ? 'chat.unmute_body' : 'chat.mute_body'), yes: t(room.value!.muted ? 'chat.unmute' : 'chat.mute'), icon: room.value!.muted ? 'bell-ring' : 'bell-off' },
}).then(done => done && chat.room.refresh())
const hide = () => act({ method: 'delete', to: chatApi.one(props.id), ask: { title: t('chat.hide_ask'), body: t('chat.hide_body'), yes: t('chat.hide'), icon: 'trash-2', tone: 'red' } }).then(done => done && leave())
const block = () => act({ method: 'post', to: chatApi.block, body: { person_id: room.value!.person_id }, ask: { title: t('chat.block_ask', { name: room.value!.name }), body: t('chat.block_body'), yes: t('chat.block'), icon: 'ban', tone: 'red' } }).then(done => done && leave())

const tools = ref(false)
const actions = computed(() => room.value
  ? [
      { icon: room.value.muted ? 'bell-ring' : 'bell-off', label: t(room.value.muted ? 'chat.unmute' : 'chat.mute'), run: mute },
      { icon: 'trash-2', label: t('chat.hide'), run: hide },
      ...(room.value.person_id
        ? [
            { icon: 'ban', label: t('chat.block'), run: block, red: true },
            { icon: 'flag', label: t('social.report'), to: `/app/report/user/${room.value.person_id}`, red: true },
          ]
        : []),
    ]
  : [])
</script>

<template>
  <div class="flex min-h-0 flex-1 flex-col overflow-hidden bg-card md:rounded-panel md:line-inset">
    <UiAsync
      :loading="chat.room.loading.value"
      :error="chat.room.error.value"
      :rows="5"
      @retry="chat.room.refresh"
    >
      <header
        v-if="room"
        class="relative flex items-center gap-2 border-b border-line p-2.5 md:p-3.5"
      >
        <UiButton
          tone="ghost"
          icon="chevron-right"
          class="md:hidden ltr:[&_svg]:rotate-180"
          :to="back"
          :label="$t('common.back')"
        />
        <SocialPersonLine
          class="flex-1"
          :name="room.name"
          :avatar="room.picture"
          :icon="room.icon"
          :to="room.to"
          :sub="typing ? $t('chat.typing') : room.as_place ? $t('chat.as', { name: room.as_place.name }) : seenAt ? $t('chat.last_here', { when: ago(seenAt) }) : undefined"
        />
        <UiButton
          tone="ghost"
          icon="menu"
          aria-haspopup="menu"
          :aria-expanded="tools"
          :label="$t('chat.options')"
          @click="tools = !tools"
        />
        <div
          v-if="tools"
          role="menu"
          class="absolute end-3 top-full z-20 mt-1 flex min-w-60 flex-col rounded-tile bg-card p-2 shadow-pop line-inset"
          @click="tools = false"
        >
          <component
            :is="action.to ? resolveComponent('UiLink') : 'button'"
            v-for="action in actions"
            :key="action.icon"
            role="menuitem"
            :to="action.to"
            class="flex min-h-12 items-center gap-3 rounded-xl px-3 font-bold hover:bg-well"
            :class="{ 'text-red': action.red }"
            @click="action.run?.()"
          >
            <UiIcon
              :name="action.icon"
              :size="26"
            />
            {{ action.label }}
          </component>
        </div>
      </header>
      <div
        ref="scroller"
        role="log"
        :aria-label="room?.name"
        class="flex min-h-0 flex-1 flex-col gap-1.5 overflow-y-auto overscroll-contain bg-page px-3 py-4 md:px-5"
        @scroll.passive="look"
        @click="tools = false"
      >
        <UiAsync
          :loading="chat.loading.value"
          :error="chat.error.value"
          @retry="chat.open"
        >
          <UiButton
            v-if="chat.older.value"
            tone="soft"
            size="sm"
            icon="history"
            class="self-center"
            @click="older"
          >
            {{ $t('chat.older') }}
          </UiButton>
          <UiEmpty
            v-if="!rows.length"
            class="m-auto"
            icon="hand-heart"
            :title="$t('chat.first')"
            :body="$t('chat.first_body')"
          />
          <!-- Few messages rest on the writing line, not under the head. -->
          <span class="mt-auto" />
          <template
            v-for="group in days"
            :key="group.day"
          >
            <p class="mx-auto my-2 rounded-full bg-well px-3 py-1 text-sm font-bold text-mute">
              {{ day(group.day) }}
            </p>
            <ChatBubble
              v-for="row in group.rows"
              :key="row.key"
              :message="row"
              :mine="chat.isMine(row)"
              :named="!!room?.as_place && chat.isMine(row)"
              :seen="wasSeen && row.key === lastMine?.key"
              @reply="replyTo = row"
              @remove="takeBack(row)"
              @again="chat.again(row)"
            />
          </template>
          <p
            v-if="typing"
            class="flex items-center gap-1.5 self-start rounded-tile bg-card px-4 py-3 line-inset"
            :aria-label="$t('chat.typing')"
          >
            <i
              v-for="n in 3"
              :key="n"
              class="size-2 animate-bounce rounded-full bg-brand"
              :style="{ animationDelay: `${n * 120}ms` }"
            />
          </p>
        </UiAsync>
      </div>
      <ChatComposer
        v-model:reply-to="replyTo"
        @send="chat.send"
        @typing="chat.type"
      />
    </UiAsync>
  </div>
</template>
