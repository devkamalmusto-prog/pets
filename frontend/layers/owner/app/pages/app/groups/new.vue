<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const leave = useLeave()
const form = useForm({ to: () => communityApi.groups, initial: () => ({ name: '', about: '', species_id: null, governorate_id: null, cover_id: null }), required: ['name'] })
async function create() {
  const answer = await form.submit({ title: t('groups.create_ask'), yes: t('common.yes_add'), icon: 'users-round' })
  if (answer) await leave(`/community/groups/${answer.data.slug}`)
}
usePageSeo(() => ({ title: t('groups.create'), hidden: true }))
</script>

<template>
  <UiSheet
    icon="users-round"
    back="/community/groups"
    :title="$t('groups.create')"
    :sub="$t('groups.create_sub')"
  >
    <UiForm
      :form="form"
      @submit="create"
    >
      <UiText
        name="name"
        icon="users-round"
        :length="80"
        :label="$t('groups.name')"
      />
      <div class="grid gap-x-4 md:grid-cols-2">
        <UiSelect
          name="species_id"
          list="species"
          icon="paw-print"
          :label="$t('filters.species')"
        />
        <UiSelect
          name="governorate_id"
          list="governorates"
          icon="map"
          :label="$t('place.governorate')"
        />
      </div>
      <UiArea
        name="about"
        :rows="2"
        :length="500"
        :label="$t('groups.about')"
      />
      <UiPhoto
        name="cover_id"
        collection="post"
        icon="image"
        :label="$t('groups.cover')"
      />
      <UiActions
        icon="plus"
        :ready="form.ready.value"
        :label="$t('groups.create')"
      />
    </UiForm>
  </UiSheet>
</template>
