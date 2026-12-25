<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const { ago } = useFormat()
const api = useApi()
const { unread } = useSession()
const list = useList(() => accountApi.notices, { client: true, query: () => ({ per_page: 15 }) })

// What arrives while the page is open joins the list.
useLive().on('notice', () => void list.refresh())

/** Opening the page is reading it. The marks stay on screen until the next visit. */
watch(() => list.items.value.length > 0 && unread.value > 0, async (now) => {
  if (now) await api.send('post', accountApi.read).then(() => unread.value = 0, () => null)
}, { immediate: true })
usePageSeo(() => ({ title: t('nav.notifications'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.notifications')"
    icon="bell"
  />
  <UiPanel>
    <UiAsync
      :loading="list.loading.value"
      :error="list.error.value"
      :empty="list.empty.value"
      icon="bell"
      :title="$t('notices.none')"
      :body="$t('notices.none_body')"
      @retry="list.refresh"
    >
      <UiRows>
        <UiRow
          v-for="notice in list.items.value"
          :key="notice.id"
          :icon="notice.icon"
          :title="notice.text"
          :sub="ago(notice.created_at)"
          :to="notice.link"
        >
          <template #state>
            <UiTag
              v-if="!notice.read"
              tone="mint"
            >
              {{ $t('notices.new') }}
            </UiTag>
          </template>
        </UiRow>
      </UiRows>
      <UiPager :pager="list.pager" />
    </UiAsync>
  </UiPanel>
</template>
