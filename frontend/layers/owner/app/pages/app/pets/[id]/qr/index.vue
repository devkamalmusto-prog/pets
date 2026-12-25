<script setup lang="ts">
import type { QrDesign } from '#layers/core/shared/types/tags'

/** One code, as many looks as the owner likes. The main look is the one on the card. */
definePageMeta({ needs: 'account' })
const { plain } = useQrColors()
const id = String(useRoute().params.id)
const { t } = useI18n()
const act = useAct()
const share = useShare()
const { data: designs, loading, error, refresh } = useQuery(() => ownerApi.designs(id), { client: true })
const base = `/app/pets/${id}/qr`
const limits = useSetup().of('tags')

const makeMain = (row: QrDesign) => act({ method: 'post', to: ownerApi.mainDesign(id, row.id), ask: { title: t('tag.main_ask', { name: row.name }), yes: t('tag.main_yes'), icon: 'star' } }).then(done => done && refresh())
const remove = (row: QrDesign) => act({ method: 'delete', to: ownerApi.design(id, row.id), ask: { title: t('tag.delete_ask', { name: row.name }), body: t('tag.delete_body'), yes: t('common.yes_delete'), icon: 'trash-2', tone: 'red' } }).then(done => done && refresh())
const { explain } = useToast()
const save = (event: MouseEvent, name: string) => {
  const drawing = (event.currentTarget as HTMLElement).closest('li')?.querySelector<SVGSVGElement>('svg[data-tag]')
  if (drawing) void saveTag(drawing, name).catch(explain)
}
</script>

<template>
  <DeskPage
    bare
    wide
    icon="qr-code"
    :title="$t('tag.title')"
    :sub="$t('tag.sub')"
  >
    <template #actions="{ pet }">
      <UiButton
        tone="soft"
        icon="share-2"
        :label="$t('common.share')"
        @click="share(pet.name, pet.qr.url)"
      />
      <UiButton
        :to="`${base}/order`"
        tone="mint"
        icon="printer"
      >
        {{ $t('order.new') }}
      </UiButton>
    </template>
    <template #default="{ pet }">
      <UiAsync
        :loading="loading"
        :error="error"
        tall
        @retry="refresh"
      >
        <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 lg:gap-4">
          <li
            v-for="row in designs?.length ? designs : [{ id: '', name: $t('tag.default'), look: plain, is_main: true }]"
            :key="row.id"
            class="flex flex-col gap-3 rounded-panel bg-card p-4 line-inset"
          >
            <div class="grid h-60 place-items-center rounded-tile bg-page p-3">
              <QrTag
                data-tag
                :value="pet.qr.url"
                :look="row.look"
                :name="pet.name"
                :icon="pet.species.icon"
                :photo="pet.photo"
                class="max-h-52 w-full"
              />
            </div>
            <div class="flex items-center gap-2">
              <b class="min-w-0 flex-1 truncate text-lg">{{ row.name }}</b>
              <UiTag
                v-if="row.is_main"
                tone="mint"
                icon="star"
              >
                {{ $t('tag.main') }}
              </UiTag>
            </div>
            <div class="mt-auto flex gap-1.5">
              <UiButton
                v-if="row.id"
                size="sm"
                tone="soft"
                icon="palette"
                class="flex-1"
                :to="`${base}/${row.id}`"
              >
                {{ $t('common.edit') }}
              </UiButton>
              <UiButton
                size="sm"
                tone="ghost"
                icon="download"
                :label="$t('tag.save')"
                :class="{ 'flex-1': !row.id }"
                @click="save($event, `${pet.slug}-${row.name}`)"
              />
              <UiButton
                size="sm"
                tone="ghost"
                icon="printer"
                :label="$t('common.print')"
                :to="`/app/pets/${id}/print${row.id ? `?design=${row.id}` : ''}`"
              />
              <UiButton
                v-if="row.id && !row.is_main"
                size="sm"
                tone="ghost"
                icon="star"
                :label="$t('tag.make_main')"
                @click="makeMain(row)"
              />
              <UiButton
                v-if="row.id"
                size="sm"
                tone="ghost"
                icon="trash-2"
                class="text-red"
                :label="$t('common.delete')"
                @click="remove(row)"
              />
            </div>
          </li>
          <li v-if="(designs?.length ?? 0) < limits.designs_per_pet">
            <UiLink
              :to="`${base}/new`"
              class="flex h-full min-h-60 flex-col items-center justify-center gap-2 rounded-panel border-2 border-dashed border-edge p-6 text-center text-brand hover:border-brand hover:bg-card"
            >
              <UiIcon
                name="palette"
                :size="64"
              />
              <b class="text-xl">{{ $t('tag.new') }}</b>
              <span class="text-mute">{{ $t('tag.new_body') }}</span>
            </UiLink>
          </li>
        </ul>
      </UiAsync>
    </template>
  </DeskPage>
</template>
