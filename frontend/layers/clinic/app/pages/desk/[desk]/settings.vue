<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.desk)
</script>

<template>
  <ClinicFrame
    v-slot="{ desk, refresh }"
    :title="$t('nav.desk_settings')"
    icon="settings"
  >
    <div class="grid items-start gap-4 md:grid-cols-[1fr_20rem] md:gap-5">
      <UiPanel>
        <ClinicSettingsForm
          :key="desk.id"
          :desk="desk"
          @saved="refresh"
        />
      </UiPanel>
      <UiPanel
        :title="$t('desk.more')"
        icon="layout-dashboard"
      >
        <UiButton
          tone="soft"
          icon="list-checks"
          :to="`/desk/${id}/services`"
        >
          {{ $t('nav.services') }}
        </UiButton>
        <UiButton
          v-if="desk.type === 'organization'"
          tone="soft"
          icon="users"
          :to="`/org/${desk.profile_id}?tab=team`"
        >
          {{ $t('desk.team') }}
        </UiButton>
        <UiButton
          tone="soft"
          icon="eye"
          :to="desk.link"
        >
          {{ $t('desk.public') }}
        </UiButton>
      </UiPanel>
    </div>
  </ClinicFrame>
</template>
