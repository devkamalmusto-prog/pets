<script setup lang="ts">
import type { CacheArea } from '#layers/admin/shared/types/control'

/** Every kept answer: on or off, for how long, and a button that empties it now. */
definePageMeta({ needs: 'platform.manage' })
const { t } = useI18n()
const { number, ago } = useFormat()
const act = useAct()
const setup = useSetup()
const areas = useQuery(() => controlApi.caches, { client: true })
const group = useQuery(() => controlApi.group('caches'), { client: true })

const form = useForm<Record<string, unknown>>({ to: () => controlApi.group('caches'), method: 'put', initial: () => ({}) })
watch(() => group.data.value, now => now && form.reset({ ...now.values }), { immediate: true })

const SPANS = [['days', 86400], ['hours', 3600], ['minutes', 60], ['seconds', 1]] as const
/** 3600 reads as one hour. */
function span(seconds: number) {
  const [name, size] = SPANS.find(([, size]) => seconds >= size && seconds % size === 0) ?? SPANS[3]
  return t(`control.span.${name}`, { n: number(seconds / size) }, seconds / size)
}

async function save() {
  if (!await form.submit({ title: t('control.save_ask', { name: t('control.group.caches') }), body: t('control.caches_body'), yes: t('common.yes_save'), icon: 'zap' })) return
  await Promise.all([setup.reload(), areas.refresh()])
}
async function clear(area?: CacheArea) {
  const name = area ? t(`control.cache.${area.key}`) : t('control.cache_all')
  if (!await act({ method: 'post', to: controlApi.clearCaches, body: { area: area?.key ?? null }, ask: { title: t('control.clear_ask', { name }), body: t('control.clear_body'), yes: t('control.clear_yes'), icon: 'refresh-cw' } })) return
  forgetAnswers()
  await Promise.all([setup.reload(), areas.refresh()])
}
usePageSeo(() => ({ title: t('control.group.caches'), hidden: true }))
</script>

<template>
  <UiSheet
    wide
    back="/admin/control?part=running"
    icon="zap"
    :title="$t('control.group.caches')"
    :sub="$t('control.about.caches')"
  >
    <template #actions>
      <UiButton
        tone="soft"
        icon="refresh-cw"
        @click="clear()"
      >
        {{ $t('control.clear_all') }}
      </UiButton>
    </template>
    <UiAsync
      :loading="areas.loading.value || group.loading.value"
      :error="areas.error.value ?? group.error.value"
      @retry="areas.refresh().then(group.refresh)"
    >
      <UiForm
        :form="form"
        @submit="save"
      >
        <ul class="flex flex-col divide-y divide-line">
          <li
            v-for="area in areas.data.value"
            :key="area.key"
            class="grid items-center gap-3 py-3 md:grid-cols-[1.2fr_1fr_auto]"
          >
            <UiToggle
              :name="`${area.key}_on`"
              :icon="area.icon"
              :label="$t(`control.cache.${area.key}`)"
              :hint="$t(`control.cache_about.${area.key}`)"
            />
            <UiText
              :name="`${area.key}_seconds`"
              type="number"
              mode="numeric"
              icon="clock"
              :disabled="!form.values[`${area.key}_on`]"
              :label="$t('control.cache_time')"
              :hint="span(Number(form.values[`${area.key}_seconds`]) || 0)"
            />
            <div class="flex items-center gap-2 md:flex-col md:items-end md:gap-1">
              <UiButton
                tone="line"
                size="sm"
                icon="refresh-cw"
                @click="clear(area)"
              >
                {{ $t('control.clear') }}
              </UiButton>
              <small class="text-mute">{{ area.cleared_at ? $t('control.cleared', { when: ago(area.cleared_at) }) : $t('control.never_cleared') }}</small>
            </div>
          </li>
        </ul>
        <UiActions
          icon="check"
          :ready="form.ready.value && form.dirty.value"
          :label="$t('common.save')"
        />
      </UiForm>
    </UiAsync>
  </UiSheet>
</template>
