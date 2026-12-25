<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { params } = useRoute()
const isNew = params.branch === 'new'
const leave = useLeave()
</script>

<template>
  <OrgPage
    v-slot="{ organization }"
    tab="branches"
    icon="map-pin"
    wide
    :title="$t(isNew ? 'org.branch_add' : 'org.branch_edit')"
  >
    <OrgBranchForm
      :organization-id="organization.id"
      :branch="organization.branches.find(one => one.id === params.branch) ?? null"
      @saved="leave(`/org/${organization.id}?tab=branches`)"
    />
  </OrgPage>
</template>
