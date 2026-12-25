<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { params } = useRoute()
const id = String(params.id)
const isNew = params.design === 'new'
const { data: designs, loading, error, refresh } = useQuery(() => ownerApi.designs(id), { client: true, when: () => !isNew })
const leave = useLeave()
</script>

<template>
  <DeskPage
    v-slot="{ pet }"
    bare
    wide
    icon="palette"
    :back="`/app/pets/${id}/qr`"
    :title="$t(isNew ? 'tag.new' : 'tag.edit')"
  >
    <UiAsync
      :loading="loading"
      :error="error"
      @retry="refresh"
    >
      <TagStudio
        :pet="pet"
        :design="designs?.find(one => one.id === params.design)"
        @saved="leave(`/app/pets/${id}/qr`)"
      />
    </UiAsync>
  </DeskPage>
</template>
