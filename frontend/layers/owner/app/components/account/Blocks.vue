<script setup lang="ts">
import type { Person } from '#layers/core/shared/types/people'

/** People this person does not want to hear from. */
const { t } = useI18n()
const act = useAct()
const list = useQuery(() => accountApi.blocks, { client: true })
const free = (one: Person) => act({ method: 'delete', to: accountApi.block(one.id), ask: { title: t('account.unblock_ask', { name: one.name }), yes: t('account.unblock'), icon: 'user-check' } }).then(done => done && list.refresh())
</script>

<template>
  <section v-if="list.data.value?.length">
    <h3 class="text-xl">
      {{ $t('account.blocks') }}
    </h3>
    <UiRows>
      <UiRow
        v-for="one in list.data.value"
        :key="one.id"
        :title="one.name"
      >
        <template #lead>
          <UiAvatar
            :media="one.avatar"
            :name="one.name"
            :size="50"
          />
        </template>
        <UiButton
          tone="soft"
          size="sm"
          icon="user-check"
          @click="free(one)"
        >
          {{ $t('account.unblock') }}
        </UiButton>
      </UiRow>
    </UiRows>
  </section>
</template>
