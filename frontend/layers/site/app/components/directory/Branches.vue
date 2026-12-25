<script setup lang="ts">
import type { Branch } from '#layers/core/shared/types/directory'

const props = defineProps<{ branches: Branch[], name: string }>()
const { area, weekday } = useFormat()
const pins = computed(() => props.branches.filter(branch => branch.address.location).map(branch => ({ id: branch.id, label: branch.name ?? props.name, ...branch.address.location! })))
const today = Object.entries(WEEK).find(([, day]) => day === new Date(dayFrom()).getUTCDay())?.[0]
const route = (branch: Branch) => `https://www.google.com/maps/dir/?api=1&destination=${branch.address.location!.lat},${branch.address.location!.lng}`
</script>

<template>
  <div class="grid gap-4 md:grid-cols-2">
    <UiMap
      v-if="pins.length"
      :pins="pins"
      class="h-72 md:h-full md:min-h-80"
    />
    <ul class="flex flex-col gap-3">
      <li
        v-for="branch in branches"
        :key="branch.id"
        class="flex flex-col gap-3 rounded-tile bg-page p-4"
      >
        <div class="flex items-center gap-3">
          <UiIcon
            name="map-pin"
            :size="34"
            class="text-brand"
          />
          <div class="min-w-0 flex-1">
            <b class="block">{{ branch.name ?? area(branch.address) }}</b>
            <p class="text-sm text-mute">
              {{ [area(branch.address), branch.address.address].filter(Boolean).join(' - ') }}
            </p>
          </div>
          <UiButton
            v-if="branch.address.location"
            :to="route(branch)"
            tone="soft"
            size="sm"
            icon="navigation"
            :label="$t('directory.route')"
          />
          <UiButton
            v-if="branch.phone"
            :to="`tel:${branch.phone}`"
            tone="soft"
            size="sm"
            icon="phone"
            :label="$t('common.call')"
          />
        </div>
        <details v-if="branch.working_hours && Object.keys(branch.working_hours).length">
          <summary class="flex min-h-11 list-none items-center gap-2 font-bold text-brand">
            <UiIcon name="clock" />{{ $t('directory.hours') }}
          </summary>
          <dl class="grid gap-1 pt-2">
            <div
              v-for="(number, day) in WEEK"
              :key="day"
              class="flex justify-between rounded-xl px-3 py-1.5"
              :class="{ 'bg-well font-bold': day === today }"
            >
              <dt>{{ weekday(number) }}</dt>
              <dd class="tabular-nums">
                <bdi
                  v-if="branch.working_hours[day]"
                  dir="ltr"
                >{{ branch.working_hours[day]!.open }} - {{ branch.working_hours[day]!.close }}</bdi>
                <template v-else>
                  {{ $t('directory.closed') }}
                </template>
              </dd>
            </div>
          </dl>
        </details>
      </li>
    </ul>
  </div>
</template>
