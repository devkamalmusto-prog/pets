<script setup lang="ts">
import type { Shown } from '../../composables/useChatRoom'

/** One message: its text, sticker, photos or card, with its time and what can be done with it. */
defineProps<{ message: Shown, mine: boolean, /** Says which colleague wrote it. */ named?: boolean, seen?: boolean }>()
defineEmits<{ reply: [], remove: [], again: [] }>()
const { clock } = useFormat()
const { t } = useI18n()
const { me } = useSession()
</script>

<template>
  <article
    class="group flex max-w-[86%] items-end gap-1 md:max-w-[70%]"
    :class="mine ? 'flex-row-reverse self-end' : 'self-start'"
  >
    <div
      class="flex min-w-0 flex-col gap-1.5"
      :class="message.sticker ? '' : ['rounded-tile px-3.5 py-2.5', mine ? 'rounded-ee-md bg-brand text-white' : 'rounded-es-md bg-card line-inset']"
    >
      <small
        v-if="named"
        class="font-bold opacity-80"
      >{{ message.sender.name }}</small>
      <p
        v-if="message.removed"
        class="flex items-center gap-2 italic opacity-75"
      >
        <UiIcon
          name="ban"
          :size="18"
        />
        {{ $t('chat.removed') }}
      </p>
      <template v-else>
        <blockquote
          v-if="message.reply_to"
          class="rounded-xl border-s-4 px-3 py-1.5 text-[0.9375rem]"
          :class="mine && !message.sticker ? 'border-mint bg-white/12' : 'border-brand bg-well text-ink'"
        >
          <b class="block text-sm">{{ message.reply_to.name }}</b>
          <span class="line-clamp-2">{{ message.reply_to.text ?? $t('chat.a_photo') }}</span>
        </blockquote>
        <img
          v-if="message.sticker?.picture"
          :src="message.sticker.picture.url"
          :alt="message.sticker.name"
          width="150"
          height="150"
          class="size-36 object-contain"
        >
        <div
          v-if="message.photos.length"
          class="grid gap-1.5"
          :class="{ 'grid-cols-2': message.photos.length > 1 }"
        >
          <a
            v-for="photo in message.photos"
            :key="photo.id"
            :href="photo.url"
            target="_blank"
            rel="noopener"
          ><img
            :src="photo.thumb_url ?? photo.url"
            :alt="$t('social.photo_of', { name: message.sender.name })"
            class="h-44 w-full rounded-xl"
            :class="message.photos.length > 1 ? 'min-w-28' : 'min-w-56'"
          ></a>
        </div>
        <p
          v-if="message.body"
          dir="auto"
          class="whitespace-pre-line text-[1.0625rem] [overflow-wrap:anywhere]"
        >
          {{ message.body }}
        </p>
        <UiLink
          v-if="message.link"
          :to="message.link.to"
          class="flex items-center gap-3 rounded-xl bg-well p-3 font-bold text-brand hover:bg-well-2"
        >
          <UiIcon
            name="link-2"
            :size="28"
          />
          <span class="min-w-0 flex-1 [overflow-wrap:anywhere]">{{ message.link.title }}</span>
          <UiIcon
            name="chevron-left"
            class="ltr:rotate-180"
          />
        </UiLink>
      </template>
      <span
        class="flex items-center gap-1 text-[0.8125rem] tabular-nums"
        :class="[mine ? 'justify-end' : '', mine && !message.sticker ? 'text-white/85' : 'text-mute']"
      >
        {{ clock(message.created_at) }}
        <UiIcon
          v-if="mine && !message.removed"
          :name="message.state === 'wait' ? 'clock' : message.state === 'failed' ? 'circle-alert' : seen ? 'check-check' : 'check'"
          :size="17"
          :aria-label="t(`chat.state.${message.state ?? (seen ? 'seen' : 'sent')}`)"
        />
      </span>
    </div>
    <div
      v-if="!message.removed && message.state !== 'wait'"
      class="flex opacity-70 group-hover:opacity-100 md:opacity-0 md:group-focus-within:opacity-100"
    >
      <UiButton
        v-if="message.state === 'failed'"
        tone="ghost"
        size="sm"
        icon="rotate-cw"
        class="text-red"
        :label="$t('common.retry')"
        @click="$emit('again')"
      />
      <template v-else>
        <UiButton
          tone="ghost"
          size="sm"
          icon="reply"
          :label="$t('chat.reply')"
          @click="$emit('reply')"
        />
        <UiButton
          v-if="message.sender.id === me?.id"
          tone="ghost"
          size="sm"
          icon="trash-2"
          :label="$t('chat.take_back')"
          @click="$emit('remove')"
        />
      </template>
    </div>
  </article>
</template>
