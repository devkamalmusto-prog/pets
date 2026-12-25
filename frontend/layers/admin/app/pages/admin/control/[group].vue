<script setup lang="ts">
/** One group of settings on a page of its own. */
definePageMeta({ needs: 'platform.manage' })
const { t } = useI18n()
const key = String(useRoute().params.group)
const { data, loading, error, refresh } = useQuery(() => controlApi.group(key), { client: true, vital: true })
/** Saved values open a fresh form. */
const version = ref(0)
const renew = () => refresh().then(() => version.value++)
usePageSeo(() => ({ title: t(`control.group.${key}`), hidden: true }))
</script>

<template>
  <UiSheet
    wide
    back="/admin/control"
    :icon="data?.icon"
    :title="$t(`control.group.${key}`)"
    :sub="$t(`control.about.${key}`)"
  >
    <UiAsync
      :loading="loading"
      :error="error"
      @retry="refresh"
    >
      <AdminGroupForm
        v-if="data"
        :key="version"
        :group="data"
        @saved="renew"
      />
    </UiAsync>
  </UiSheet>
</template>
