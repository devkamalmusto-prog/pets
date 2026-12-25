<script setup lang="ts">
import type { RatedKind, Rating } from '#layers/core/shared/types/ratings'

/** What people said about a doctor, a place or a host. Whoever was rated may answer once under each. */
const props = defineProps<{ kind: RatedKind, id: string, /** The reader answers for the rated side. */ answers?: boolean }>()
const { ago } = useFormat()
const list = useList(() => openApi.ratings(props.kind, props.id), { query: () => ({ per_page: 8 }) })
const answering = ref<Rating | null>(null)
</script>

<template>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    icon="star"
    :title="$t('rating.none')"
    :body="$t('rating.none_body')"
    @retry="list.refresh"
  >
    <ul class="flex flex-col divide-y divide-line">
      <li
        v-for="row in list.items.value"
        :key="row.id"
        class="flex flex-col gap-2 py-4 first:pt-0"
      >
        <SocialPersonLine
          :name="row.author.name"
          :to="`/people/${row.author.slug}`"
          :avatar="row.author.avatar"
          :sub="ago(row.created_at)"
        >
          <RatingRow
            :stars="row.stars"
            class="ms-auto"
          />
        </SocialPersonLine>
        <p
          v-if="row.words"
          dir="auto"
          class="whitespace-pre-line"
        >
          {{ row.words }}
        </p>
        <p
          v-if="row.reply"
          dir="auto"
          class="rounded-xl border-s-4 border-mint bg-page px-4 py-2.5"
        >
          <b class="block text-sm text-mint-ink">{{ $t('rating.reply') }}</b>
          {{ row.reply }}
        </p>
        <RatingReply
          v-if="answers && answering?.id === row.id"
          :rating="row"
          @saved="answering = null; list.refresh()"
        />
        <UiButton
          v-else-if="answers"
          tone="soft"
          size="sm"
          icon="reply"
          class="self-start"
          @click="answering = row"
        >
          {{ $t(row.reply ? 'rating.reply_edit' : 'rating.reply_add') }}
        </UiButton>
      </li>
    </ul>
    <UiPager :pager="list.pager" />
  </UiAsync>
</template>
