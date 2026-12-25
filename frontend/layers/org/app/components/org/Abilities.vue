<script setup lang="ts">
import type { MemberRole, WorkAbility } from '#layers/core/shared/types/directory'

/** What a member of the team may do. A manager may do everything, so nothing is chosen for them. */
const form = inject(FORM)!
const role = computed(() => form.values.role as MemberRole)
const chosen = computed(() => form.values.abilities as WorkAbility[])
const flip = (one: WorkAbility) => form.change('abilities', chosen.value.includes(one) ? chosen.value.filter(kept => kept !== one) : [...chosen.value, one])
</script>

<template>
  <p
    v-if="role === 'manager'"
    class="flex items-center gap-3 rounded-2xl bg-page p-3.5 font-bold"
  >
    <UiIcon
      name="shield-check"
      :size="32"
      class="text-brand"
    />{{ $t('org.manager_all') }}
  </p>
  <fieldset v-else>
    <legend class="mb-2 font-bold">
      {{ $t('org.abilities') }}
    </legend>
    <div class="grid gap-2.5 md:grid-cols-2">
      <UiToggle
        v-for="(icon, one) in WORK_ABILITIES"
        :key="one"
        :icon="icon"
        :model-value="chosen.includes(one)"
        :label="$t(`org.ability.${one}`)"
        :hint="$t(`org.ability_hint.${one}`)"
        @update:model-value="flip(one)"
      />
    </div>
  </fieldset>
</template>
