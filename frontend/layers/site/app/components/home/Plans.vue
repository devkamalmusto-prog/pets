<script setup lang="ts">
/** The offers of the day, on the first page people see. */
</script>

<template>
  <section class="flex flex-col gap-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
      <h2 class="text-3xl md:text-4xl">
        {{ $t('home.plans') }}
      </h2>
      <UiButton
        to="/pricing"
        tone="soft"
        icon="badge-percent"
      >
        {{ $t('home.plans_all') }}
      </UiButton>
    </div>
    <PricePlans :to="plan => plan.is_free ? '/app/pets/new' : `/app/billing/${plan.id}`" />
  </section>
</template>
