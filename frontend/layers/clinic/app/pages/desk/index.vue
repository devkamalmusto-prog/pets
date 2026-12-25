<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const localePath = useLocalePath()
const list = useQuery(() => deskApi.mine, { client: true })
// Most people work at one place, so there is nothing to choose.
watch(list.data, rows => rows?.length === 1 && navigateTo(localePath(`/desk/${rows[0]!.id}`), { replace: true }), { immediate: true })
usePageSeo(() => ({ title: t('nav.desk'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.desk')"
    :sub="$t('desk.sub')"
    icon="calendar-check"
  />
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.data.value?.length === 0"
    icon="hospital"
    :title="$t('desk.none')"
    :body="$t('desk.none_body')"
    tall
    @retry="list.refresh"
  >
    <template #empty>
      <UiButton
        to="/app/work"
        icon="building-2"
      >
        {{ $t('nav.work') }}
      </UiButton>
    </template>
    <UiGrid>
      <UiLink
        v-for="row in list.data.value"
        :key="row.id"
        :to="`/desk/${row.id}`"
        class="flex flex-col gap-3.5 rounded-tile bg-card p-4 line-inset hover:bg-well md:rounded-panel"
      >
        <span class="flex items-center gap-3.5">
          <UiAvatar
            v-if="row.picture"
            :media="row.picture"
            :size="72"
          />
          <UiWell
            v-else
            :icon="row.icon"
            :size="72"
          />
          <span class="min-w-0">
            <b class="block truncate text-xl">{{ row.name }}</b>
            <small class="text-[0.9375rem] text-mute">{{ $t(row.type === 'vet' ? 'desk.own' : 'desk.shared') }}</small>
          </span>
        </span>
        <span class="flex flex-wrap gap-1.5">
          <UiTag
            :tone="row.is_open ? 'mint' : 'soft'"
            :icon="row.is_open ? 'calendar-check' : 'lock'"
          >{{ $t(row.is_open ? 'desk.open' : 'desk.closed') }}</UiTag>
          <UiTag
            v-if="row.waiting"
            tone="amber"
            icon="clock"
          >{{ $t('desk.waiting', { n: row.waiting }, row.waiting) }}</UiTag>
        </span>
      </UiLink>
    </UiGrid>
  </UiAsync>
</template>
