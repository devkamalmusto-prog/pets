<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const localePath = useLocalePath()
const act = useAct()
const { data: row, loading, error, refresh } = useQuery(() => orgApi.one(id), { client: true, vital: true })
const TABS = [['profile', 'id-card'], ['branches', 'map-pin'], ['team', 'users'], ['pets', 'paw-print'], ['posts', 'message-circle-heart']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(key === 'profile' ? 'profile.about' : `profile.${key}`) })))

async function remove() {
  const done = await act({ method: 'delete', to: orgApi.one(id), ask: { title: t('org.delete_ask', { name: row.value?.name }), body: t('org.delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' } })
  if (done) await navigateTo(localePath('/app/work'))
}
usePageSeo(() => ({ title: row.value?.name ?? t('nav.work'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    :rows="4"
    @retry="refresh"
  >
    <template v-if="row">
      <UiPageHead
        :title="row.name"
        :sub="$t(`directory.kind.${row.kind}`)"
        :icon="row.icon"
      >
        <UiButton
          v-if="row.status === 'approved' && row.has_desk"
          to="/desk"
          tone="mint"
          icon="calendar-check"
        >
          {{ $t('nav.desk') }}
        </UiButton>
        <UiButton
          v-if="row.status === 'approved'"
          :to="`/directory/${row.slug}`"
          tone="soft"
          icon="eye"
        >
          {{ $t('org.public') }}
        </UiButton>
        <UiButton
          tone="ghost"
          icon="trash-2"
          class="text-red"
          :label="$t('common.delete')"
          @click="remove"
        />
      </UiPageHead>
      <ReviewState
        v-if="row.status !== 'approved'"
        :status="row.status"
        :note="row.review_note"
      />
      <UiPanel>
        <UiTabs
          v-model="tab"
          :tabs="tabs"
          :label="row.name"
        />
        <OrgForm
          v-if="tab === 'profile'"
          :organization="row"
          @saved="refresh"
        />
        <OrgBranches
          v-else-if="tab === 'branches'"
          :organization="row"
          @changed="refresh"
        />
        <OrgTeam
          v-else-if="tab === 'team'"
          :organization-id="row.id"
        />
        <OrgPets
          v-else-if="tab === 'pets'"
          :organization-id="row.id"
        />
        <OrgPosts
          v-else
          :organization="row"
        />
      </UiPanel>
    </template>
  </UiAsync>
</template>
