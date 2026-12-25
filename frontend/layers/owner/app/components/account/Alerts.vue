<script setup lang="ts">
/** How notifications reach this person outside the platform. */
const { t } = useI18n()
const { me, set } = useSession()
const act = useAct()
const push = usePush()
onMounted(push.look)

const words = computed(() => t(`push.${push.state.value}`))
async function toggleMail() {
  const on = !me.value?.preferences.mail
  const answer = await act({ method: 'patch', to: accountApi.me, body: { preferences: { mail: on } }, ask: { title: t(on ? 'push.mail_on_ask' : 'push.mail_off_ask'), yes: t('common.yes_save'), icon: 'mail' } })
  if (answer) set(answer.data)
}
</script>

<template>
  <div class="grid gap-3 md:grid-cols-2">
    <UiToggle
      icon="bell-ring"
      :model-value="push.state.value === 'on'"
      :disabled="!['on', 'ready'].includes(push.state.value)"
      :label="$t('push.device')"
      :hint="words"
      @update:model-value="push.state.value === 'on' ? push.turnOff() : push.turnOn()"
    />
    <UiToggle
      icon="mail"
      :model-value="me?.preferences.mail"
      :disabled="!me?.email"
      :label="$t('push.mail')"
      :hint="$t(me?.email ? 'push.mail_hint' : 'push.mail_none')"
      @update:model-value="toggleMail"
    />
  </div>
</template>
