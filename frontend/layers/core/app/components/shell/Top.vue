<script setup lang="ts">
const { items, isOpen } = useNav()
const { me, ready, unread, can } = useSession()
const { count: chats } = useUnreadChats()
const { locale } = useI18n()
const switchTo = useSwitchLocalePath()
const other = computed(() => locale.value === 'ar' ? 'en' : 'ar')
const menu = ref(false)
</script>

<template>
  <header class="no-print sticky top-0 z-30 border-b border-line bg-card">
    <div class="wrap flex h-15 items-center gap-1 md:h-19 md:gap-4 lg:gap-6">
      <ShellLogo />
      <nav
        :aria-label="$t('nav.main')"
        class="mx-auto hidden gap-1 md:flex lg:gap-0.5"
      >
        <UiLink
          v-for="item in items"
          :key="item.to"
          :to="item.to"
          :aria-current="isOpen(item) ? 'page' : undefined"
          :title="item.label"
          class="group flex h-13 items-center gap-2 rounded-2xl text-[0.96875rem] font-bold text-mute hover:bg-page hover:text-brand aria-[current=page]:bg-brand aria-[current=page]:text-white"
          :class="items.length > 7 ? 'px-2' : 'px-3'"
        >
          <UiIcon
            :name="item.icon"
            :size="26"
          />
          <!-- Where there is no room for every label, only the open page keeps its own. -->
          <span
            class="whitespace-nowrap group-aria-[current=page]:not-sr-only"
            :class="items.length > 8 ? 'sr-only' : items.length > 7 ? 'max-[89rem]:sr-only' : items.length > 6 ? 'max-[84rem]:sr-only' : 'max-lg:sr-only'"
          >{{ item.label }}</span>
        </UiLink>
      </nav>
      <div class="ms-auto flex items-center gap-1 md:ms-0">
        <UiButton
          to="/search"
          tone="ghost"
          icon="search"
          class="max-md:hidden"
          :label="$t('nav.search')"
        />
        <!-- The other language is a page of its own: its words, direction and texts arrive together. -->
        <NuxtLink
          external
          :to="switchTo(other)"
          :lang="other"
          class="grid h-11 place-items-center rounded-xl px-1.5 text-[0.9375rem] md:px-2.5 font-bold text-brand hover:bg-well"
        >
          {{ $t('nav.language') }}
        </NuxtLink>
        <template v-if="me">
          <ShellAlert
            v-if="can('community.write')"
            to="/chat"
            icon="message-circle"
            :label="$t('nav.chat')"
            :count="chats"
          />
          <ShellAlert
            to="/app/notifications"
            icon="bell"
            :label="$t('nav.notifications')"
            :count="unread"
          />
          <button
            type="button"
            :aria-label="$t('nav.menu')"
            aria-haspopup="dialog"
            @click="menu = true"
          >
            <UiAvatar
              :media="me.avatar"
              :size="44"
              ring="mint"
            />
          </button>
        </template>
        <UiButton
          v-else
          to="/login"
          size="sm"
          icon="log-in"
          :class="['max-[24rem]:[&>svg]:hidden', { invisible: !ready }]"
        >
          {{ $t('nav.login') }}
        </UiButton>
      </div>
    </div>
    <ShellMenu
      v-if="me"
      v-model="menu"
    />
  </header>
</template>
