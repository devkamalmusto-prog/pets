<script setup lang="ts">
/** Opens the conversation with a person or an organization, new or old. */
const props = defineProps<{ personId?: string, organizationId?: string, /** Writes in the name of the organization. */ asPlace?: boolean, name: string, tone?: 'brand' | 'soft' | 'line' | 'mint', size?: 'sm' | 'md' | 'lg', bare?: boolean }>()
const api = useApi()
const localePath = useLocalePath()
const { me } = useSession()
const { explain } = useToast()
const signedIn = useSignedIn()
const busy = ref(false)

const open = () => signedIn(async () => {
  busy.value = true
  try {
    const { data } = await api.send('post', chatApi.open, { person_id: props.personId, organization_id: props.organizationId, as_place: props.asPlace })
    await navigateTo(localePath(`/chat/${data.id}`))
  }
  catch (error) {
    explain(error)
  }
  finally {
    busy.value = false
  }
})
</script>

<template>
  <UiButton
    v-if="!personId || personId !== me?.id"
    :tone="tone ?? 'soft'"
    :size="size"
    icon="message-circle"
    :busy="busy"
    :label="bare ? $t('social.message_to', { name }) : undefined"
    @click="open"
  >
    <template
      v-if="!bare"
      #default
    >
      {{ $t('social.message') }}
    </template>
  </UiButton>
</template>
