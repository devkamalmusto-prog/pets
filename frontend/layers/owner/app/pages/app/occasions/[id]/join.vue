<script setup lang="ts">
/** Asking to join someone else's occasion with one of my pets. */
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.id)
const { t } = useI18n()
const { data: occasion, loading, error, refresh } = useQuery(() => ownerApi.occasion(id), { client: true, vital: true })
const pets = useQuery(() => ownerApi.pets, { client: true, query: () => ({ per_page: 50 }) })
const choices = computed(() => (pets.data.value ?? []).map(pet => ({ value: pet.id, label: pet.name, icon: pet.species.icon, media: pet.photo })))
const form = useForm({ to: () => ownerApi.join(id), initial: () => ({ pet_id: null as string | null }), required: ['pet_id'] })
const leave = useLeave()
async function send() {
  if (await form.submit({ title: t('occasion.join_ask', { title: occasion.value!.title }), yes: t('common.yes_send'), icon: 'paw-print', tone: 'mint' })) await leave(`/app/occasions/${id}`)
}
usePageSeo(() => ({ title: t('occasion.join'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading || pets.loading.value"
    :error="error"
    @retry="refresh"
  >
    <UiSheet
      v-if="occasion"
      icon="paw-print"
      :back="occasion.is_public ? `/occasions/${occasion.slug}` : '/app/occasions'"
      :title="$t('occasion.join')"
      :sub="occasion.title"
    >
      <UiEmpty
        v-if="!choices.length"
        icon="paw-print"
        :title="$t('occasion.no_pets')"
      >
        <UiButton
          to="/app/pets/new"
          icon="plus"
        >
          {{ $t('nav.add') }}
        </UiButton>
      </UiEmpty>
      <UiForm
        v-else
        :form="form"
        @submit="send"
      >
        <UiChoice
          name="pet_id"
          :columns="3"
          :label="$t('occasion.who_comes')"
          :choices="choices"
        />
        <UiActions
          icon="send"
          tone="mint"
          :ready="form.ready.value"
          :label="$t('common.send')"
        />
      </UiForm>
    </UiSheet>
  </UiAsync>
</template>
