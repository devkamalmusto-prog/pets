<script setup lang="ts">
import type { ReviewStatus } from '#layers/core/shared/types/directory'

/** Where a profile stands with the reviewers, said the same way to vets and organizations. */
defineProps<{ status: ReviewStatus, note?: string | null }>()
</script>

<template>
  <div class="flex items-center gap-3 rounded-tile bg-page p-4">
    <UiWell
      :icon="REVIEW_STATUS[status].icon"
      :tone="status === 'approved' ? 'mint' : status === 'rejected' ? 'red' : 'amber'"
    />
    <div>
      <b class="block">{{ $t(`review.${status}`) }}</b>
      <p class="text-sm text-mute">
        {{ note || $t(`review.${status}_body`) }}
      </p>
    </div>
  </div>
</template>
