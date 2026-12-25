<script setup lang="ts">
/** One value of a managed list, on a page drawn from what the API says about the list. */
definePageMeta({ needs: 'admin.view' })
const { params } = useRoute()
const { t } = useI18n()
const key = String(params.list)
const isNew = params.row === 'new'
const schema = useQuery(() => adminApi.lists, { client: true, vital: true })
const row = useQuery(() => adminApi.row(key, String(params.row)), { client: true, vital: true, when: () => !isNew })
const list = computed(() => schema.data.value?.find(one => one.key === key))
const back = `/admin/lists?list=${key}`
const leave = useLeave()
usePageSeo(() => ({ title: t('nav.lists'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="schema.loading.value || row.loading.value"
    :error="schema.error.value ?? row.error.value"
    :empty="!list"
    icon="list-checks"
    @retry="row.refresh"
  >
    <UiSheet
      v-if="list"
      wide
      :icon="LIST_ICONS[key] ?? 'list-checks'"
      :back="back"
      :title="isNew ? $t('common.add') : key === 'site_texts' ? $t(`admin.key.${row.data.value?.key}`) : row.data.value?.label ?? ''"
      :sub="$t(`admin.list.${key}`)"
    >
      <AdminRowForm
        :list="list"
        :row="row.data.value"
        @saved="leave(back)"
      />
    </UiSheet>
  </UiAsync>
</template>
