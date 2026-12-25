<script setup lang="ts">
definePageMeta({ needs: 'account' })
const { t } = useI18n()
const { me } = useSession()
const list = useList(() => ownerApi.pets, { client: true, query: () => ({ per_page: 30 }) })
const chosen = useTab<string>(() => list.items.value.map(pet => pet.id), 'pet')
usePageSeo(() => ({ title: t('nav.my_pets'), hidden: true }))
</script>

<template>
  <h1 class="sr-only">
    {{ $t('owner.hello', { name: me?.name }) }}
  </h1>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.empty.value"
    :rows="4"
    @retry="list.refresh"
  >
    <template #empty>
      <UiPanel>
        <UiEmpty
          icon="paw-print"
          :title="$t('owner.first', { name: me?.name })"
          :body="$t('owner.first_body')"
        >
          <UiButton
            to="/app/pets/new"
            size="lg"
            icon="plus"
          >
            {{ $t('owner.add') }}
          </UiButton>
        </UiEmpty>
      </UiPanel>
    </template>
    <DeskSwitcher
      v-model="chosen"
      :pets="list.items.value"
    />
    <DeskView
      v-if="chosen"
      :id="chosen"
      :key="chosen"
    />
  </UiAsync>
</template>
