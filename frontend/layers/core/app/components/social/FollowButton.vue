<script setup lang="ts">
import type { FollowTarget } from '#layers/core/shared/types/people'

const props = defineProps<{ type: FollowTarget, id: string, name: string }>()
const { follows, toggle } = useFollowing()
const { explain } = useToast()
const signedIn = useSignedIn()
const confirm = useConfirm()
const { t } = useI18n()
const busy = ref(false)
const on = computed(() => follows(props.type, props.id))

/** Following is one tap. Leaving asks first. */
const press = () => signedIn(async () => {
  const run = async () => {
    busy.value = true
    await toggle(props.type, props.id).catch(explain).finally(() => busy.value = false)
  }
  if (on.value) await confirm({ title: t('social.unfollow_ask', { name: props.name }), yes: t('social.unfollow_yes'), icon: 'heart', tone: 'brand' }, run)
  else await run()
})
</script>

<template>
  <UiButton
    :tone="on ? 'mint' : 'soft'"
    :icon="on ? 'check' : 'heart'"
    :busy="busy"
    :aria-pressed="on"
    @click="press"
  >
    {{ $t(on ? 'social.following' : 'social.follow') }}
  </UiButton>
</template>
