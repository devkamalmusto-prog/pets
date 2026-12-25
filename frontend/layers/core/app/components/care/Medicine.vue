<script setup lang="ts">
import type { Medicine } from '#layers/core/shared/types/schedule'

/** One medicine and the doses of today. A tap gives a dose, a tap on the last one takes it back. */
const props = defineProps<{ medicine: Medicine, by: Door }>()
const emit = defineEmits<{ changed: [] }>()
const { t } = useI18n()
const { date } = useFormat()
const act = useAct()

const given = ref(props.medicine.doses_today)
watch(() => props.medicine.doses_today, now => given.value = now)
const doses = computed(() => Array.from({ length: props.medicine.times_per_day }, (_, index) => index < given.value))
const until = computed(() => props.medicine.ends_on ? t('medicine.until', { date: date(props.medicine.ends_on, 'medium') }) : t('medicine.open_end'))

async function tick(index: number) {
  const back = index === given.value - 1
  if (!back && index !== given.value) return
  const done = await act({
    method: back ? 'delete' : 'post',
    to: careApi(props.by, props.medicine.pet_id).doses(props.medicine.id),
    ask: { title: t(back ? 'medicine.back_ask' : 'medicine.give_ask', { name: props.medicine.name }), body: props.medicine.dose ?? undefined, yes: t(back ? 'medicine.back_yes' : 'medicine.give_yes'), icon: 'pill', tone: back ? 'amber' : 'mint' },
  })
  if (!done) return
  given.value = done.data.doses_today
  emit('changed')
}
</script>

<template>
  <li class="flex flex-col gap-3 rounded-tile bg-page p-4">
    <div class="flex items-start gap-3">
      <slot name="lead">
        <UiWell
          icon="pill"
          :tone="medicine.is_current ? 'brand' : 'amber'"
        />
      </slot>
      <div class="min-w-0 flex-1">
        <b class="block text-lg leading-tight">{{ medicine.name }}</b>
        <p class="text-[0.9375rem] text-mute">
          {{ [medicine.dose, $t('medicine.times', { n: medicine.times_per_day }, medicine.times_per_day), until].filter(Boolean).join(' · ') }}
        </p>
        <p
          v-if="medicine.instructions || medicine.by_vet"
          class="text-[0.9375rem]"
        >
          {{ [medicine.instructions, medicine.by_vet && $t('visit.by_vet', { name: medicine.by_vet })].filter(Boolean).join(' ') }}
        </p>
      </div>
      <div
        v-if="medicine.is_current"
        class="flex"
      >
        <slot />
      </div>
      <UiTag
        v-else
        icon="history"
      >
        {{ $t('medicine.ended') }}
      </UiTag>
    </div>
    <div
      v-if="medicine.is_current"
      class="flex flex-wrap items-center gap-2"
      role="group"
      :aria-label="$t('medicine.today')"
    >
      <span class="text-[0.9375rem] font-bold">{{ $t('medicine.today') }}</span>
      <button
        v-for="(done, index) in doses"
        :key="index"
        type="button"
        :aria-pressed="done"
        :aria-label="$t('medicine.dose_n', { n: index + 1 })"
        :disabled="index > given || index < given - 1"
        class="grid size-12 place-items-center rounded-2xl transition-colors disabled:opacity-70"
        :class="done ? 'bg-mint text-deep' : 'border-2 border-dashed border-edge bg-card text-brand enabled:hover:border-brand'"
        @click="tick(index)"
      >
        <UiIcon
          :name="done ? 'check' : 'pill'"
          :size="26"
        />
      </button>
      <b class="ms-auto text-[0.9375rem] tabular-nums text-mute">{{ given }}/{{ medicine.times_per_day }}</b>
    </div>
  </li>
</template>
