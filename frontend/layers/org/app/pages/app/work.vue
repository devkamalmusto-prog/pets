<script setup lang="ts">
import type { Membership } from '#layers/core/shared/types/directory'

definePageMeta({ needs: 'account' })
const { t } = useI18n()
const act = useAct()
const list = useQuery(() => orgApi.mine, { client: true })

const accept = (row: Membership) => act({ method: 'post', to: orgApi.accept(row.id), ask: { title: t('org.accept_ask', { name: row.organization.name }), yes: t('org.accept_yes'), icon: 'building-2', tone: 'mint' } }).then(done => done && list.refresh())
const leave = (row: Membership) => act({ method: 'delete', to: orgApi.member(row.id), ask: { title: t(row.accepted ? 'org.leave_ask' : 'org.refuse_ask', { name: row.organization.name }), yes: t(row.accepted ? 'org.leave_yes' : 'org.refuse_yes'), icon: 'log-out', tone: 'red' } }).then(done => done && list.refresh())
usePageSeo(() => ({ title: t('nav.work'), hidden: true }))
</script>

<template>
  <UiPageHead
    :title="$t('nav.work')"
    icon="building-2"
  >
    <UiButton
      to="/org/new"
      icon="plus"
    >
      {{ $t('org.new') }}
    </UiButton>
  </UiPageHead>
  <UiAsync
    :loading="list.loading.value"
    :error="list.error.value"
    :empty="list.data.value?.length === 0"
    icon="building-2"
    :title="$t('org.none')"
    :body="$t('org.none_body')"
    tall
    @retry="list.refresh"
  >
    <UiGrid>
      <article
        v-for="row in list.data.value"
        :key="row.id"
        class="flex flex-col gap-3.5 rounded-tile bg-card p-4 line-inset md:rounded-panel"
      >
        <div class="flex items-center gap-3.5">
          <UiWell
            :icon="row.organization.icon"
            :size="72"
          />
          <div class="min-w-0">
            <h2 class="truncate text-xl">
              {{ row.organization.name }}
            </h2>
            <p class="text-sm text-mute">
              {{ $t(`directory.kind.${row.organization.kind}`) }}
            </p>
          </div>
        </div>
        <div class="flex flex-wrap gap-1.5">
          <UiTag icon="user">
            {{ $t(`profile.role.${row.role}`) }}
          </UiTag>
          <UiTag
            :tone="REVIEW_STATUS[row.organization.status].tone"
            :icon="REVIEW_STATUS[row.organization.status].icon"
          >
            {{ $t(`review.${row.organization.status}`) }}
          </UiTag>
        </div>
        <div class="mt-auto flex gap-2">
          <template v-if="!row.accepted">
            <UiButton
              tone="mint"
              size="sm"
              icon="check"
              class="flex-1"
              @click="accept(row)"
            >
              {{ $t('org.accept') }}
            </UiButton>
            <UiButton
              tone="line"
              size="sm"
              @click="leave(row)"
            >
              {{ $t('org.refuse') }}
            </UiButton>
          </template>
          <template v-else>
            <UiButton
              v-if="row.organization.has_desk && row.organization.status === 'approved' && row.abilities.some(one => AT_DESK.includes(one))"
              to="/desk"
              tone="mint"
              size="sm"
              icon="calendar-check"
              class="flex-1"
            >
              {{ $t('nav.desk') }}
            </UiButton>
            <UiButton
              :to="row.role === 'manager' ? `/org/${row.organization.id}` : `/directory/${row.organization.slug}`"
              tone="soft"
              size="sm"
              :icon="row.role === 'manager' ? 'settings' : 'eye'"
              class="flex-1"
            >
              {{ $t(row.role === 'manager' ? 'org.manage' : 'directory.open') }}
            </UiButton>
            <UiButton
              v-if="row.role !== 'manager'"
              tone="ghost"
              size="sm"
              icon="log-out"
              class="text-red"
              :label="$t('org.leave')"
              @click="leave(row)"
            />
          </template>
        </div>
      </article>
    </UiGrid>
  </UiAsync>
</template>
