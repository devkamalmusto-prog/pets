<script setup lang="ts">
import type { OwnerLostAlert } from '#layers/core/shared/types/pets'

const props = defineProps<{ alert: OwnerLostAlert }>()
const emit = defineEmits<{ changed: [] }>()
const { t } = useI18n()
const { ago, area, time } = useFormat()
const act = useAct()
const share = useShare()
const { public: { siteUrl } } = useRuntimeConfig()

const pins = computed(() => [
  ...(props.alert.address.location ? [{ id: 'start', label: t('lost.last_seen'), tone: 'red' as const, ...props.alert.address.location }] : []),
  ...props.alert.sightings.map(row => ({ id: row.id, label: time(row.seen_at), ...row.location })),
])
const facts = computed(() => [
  { label: t('lost.last_seen'), value: time(props.alert.last_seen_at), icon: 'clock' },
  { label: t('lost.where'), value: area(props.alert.address), icon: 'map-pin' },
  { label: t('report.radius'), value: t('unit.km', { n: props.alert.radius_km }), icon: 'radar' },
  { label: t('report.notified'), value: props.alert.notified_count, icon: 'bell' },
])
const resolve = (outcome: 'found' | 'cancelled') => act({
  method: 'post',
  to: ownerApi.resolveAlert(props.alert.id),
  body: { outcome },
  ask: { title: t(`report.${outcome}_ask`, { name: props.alert.pet.name }), body: t(`report.${outcome}_body`), yes: t(`report.${outcome}_yes`), icon: outcome === 'found' ? 'heart-handshake' : 'ban', tone: outcome === 'found' ? 'mint' : 'brand' },
}).then(done => done && emit('changed'))
</script>

<template>
  <div class="flex flex-wrap gap-2.5">
    <UiButton
      tone="mint"
      size="lg"
      icon="heart-handshake"
      class="flex-1 md:flex-none"
      @click="resolve('found')"
    >
      {{ $t('report.found') }}
    </UiButton>
    <UiButton
      size="lg"
      icon="share-2"
      class="flex-1 md:flex-none"
      @click="share($t('lost.page_title', { name: alert.pet.name, area: area(alert.address) }), `${siteUrl}/lost/${alert.id}`)"
    >
      {{ $t('common.share') }}
    </UiButton>
    <UiButton
      tone="line"
      size="lg"
      icon="ban"
      @click="resolve('cancelled')"
    >
      {{ $t('report.cancel') }}
    </UiButton>
  </div>
  <UiPanel>
    <UiFacts :facts="facts" />
  </UiPanel>
  <div class="grid gap-4 md:grid-cols-2">
    <UiPanel
      :title="$t('report.sightings')"
      icon="eye"
    >
      <UiRows v-if="alert.sightings.length">
        <UiRow
          v-for="row in alert.sightings"
          :key="row.id"
          :icon="row.source === 'scan' ? 'qr-code' : 'eye'"
          :title="row.note || $t(row.source === 'scan' ? 'report.scanned' : 'report.seen')"
          :sub="ago(row.seen_at)"
        >
          <a
            v-for="photo in row.photos"
            :key="photo.id"
            :href="photo.url"
            target="_blank"
            rel="noopener"
          ><img
            :src="photo.thumb_url ?? photo.url"
            :alt="$t('report.photo')"
            class="size-12 rounded-xl"
          ></a>
          <UiButton
            v-if="row.phone"
            :to="`tel:${row.phone}`"
            size="sm"
            icon="phone"
            :label="$t('common.call')"
          />
          <UiButton
            :to="`https://www.google.com/maps/search/?api=1&query=${row.location.lat},${row.location.lng}`"
            size="sm"
            tone="soft"
            icon="map-pin"
            :label="$t('common.map')"
          />
        </UiRow>
      </UiRows>
      <UiEmpty
        v-else
        icon="eye"
        :title="$t('report.no_sightings')"
        :body="$t('report.no_sightings_body')"
      />
    </UiPanel>
    <UiMap
      v-if="pins.length"
      :pins="pins"
      class="min-h-80"
    />
  </div>
</template>
