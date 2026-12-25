<script setup lang="ts">
defineProps<{ title: string, sub?: string, picture?: 'dog' | 'cat' }>()
const { picture: pictureOf } = useSetup()
</script>

<template>
  <section class="mx-auto grid w-full max-w-5xl overflow-hidden rounded-panel bg-card line-inset md:grid-cols-2">
    <div class="flex flex-col gap-5 p-5 md:p-10">
      <header>
        <h1 class="text-3xl">
          {{ title }}
        </h1>
        <p
          v-if="sub"
          class="mt-1 text-mute"
        >
          {{ sub }}
        </p>
      </header>
      <slot />
    </div>
    <img
      :src="pictureOf(picture ?? 'dog')"
      alt=""
      width="560"
      height="560"
      class="hidden size-full object-[50%_25%] md:block"
    >
  </section>
</template>
