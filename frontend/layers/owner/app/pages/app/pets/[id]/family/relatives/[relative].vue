<script setup lang="ts">
import type { RelativeKind } from '#layers/core/shared/types/family'

definePageMeta({ needs: 'account' })
const { params, query } = useRoute()
const { t } = useI18n()
const id = String(params.id)
const isNew = params.relative === 'new'
const relative = useQuery(() => ownerApi.relative(id, String(params.relative)), { client: true, vital: true, when: () => !isNew })

const place = computed(() => relative.data.value?.place ?? (typeof query.place === 'string' && /^[sd]{1,3}$/.test(query.place) ? query.place : null))
const kind = computed<RelativeKind>(() => relative.data.value?.kind ?? (place.value ? 'ancestor' : (['sibling', 'child', 'mate'] as const).find(one => one === query.kind) ?? 'sibling'))
const title = computed(() => relative.data.value
  ? t('family.edit_title', { name: relative.data.value.name })
  : place.value ? t('family.write_title', { role: t(`family.role.${place.value.length > 2 ? (place.value.endsWith('s') ? 'great_s' : 'great_d') : place.value}`) }) : t(`family.add.${kind.value}`))
const leave = useLeave()
</script>

<template>
  <DeskPage
    v-slot="{ pet }"
    tab="family"
    icon="network"
    :title="title"
  >
    <UiAsync
      :loading="relative.loading.value"
      :error="relative.error.value"
      @retry="relative.refresh"
    >
      <DeskRelativeForm
        :pet="pet"
        :relative="relative.data.value"
        :kind="kind"
        :place="place"
        @saved="leave(`/app/pets/${id}?tab=family`)"
      />
    </UiAsync>
  </DeskPage>
</template>
