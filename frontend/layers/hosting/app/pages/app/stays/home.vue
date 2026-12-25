<script setup lang="ts">
definePageMeta({ needs: 'pets.manage' })
const { t } = useI18n()
const { data: host, loading, error, refresh } = useQuery(() => hostingApi.me, { client: true })
usePageSeo(() => ({ title: t('host.home'), hidden: true }))
</script>

<template>
  <UiSheet
    :title="$t('host.home')"
    :sub="$t('host.home_sub')"
    icon="house-heart"
    wide
    back="/app/stays"
  >
    <template #actions>
      <UiButton
        v-if="host?.is_open"
        :to="`/hosts/${host.person.slug}`"
        tone="soft"
        icon="eye"
      >
        {{ $t('account.public') }}
      </UiButton>
    </template>
    <UiAsync
      :loading="loading"
      :error="error"
      @retry="refresh"
    >
      <HostForm
        :host="host"
        @saved="refresh"
      />
    </UiAsync>
  </UiSheet>
</template>
