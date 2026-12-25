<script setup lang="ts">
definePageMeta({ needs: 'account' })
const id = String(useRoute().params.id)
const designs = useQuery(() => ownerApi.designs(id), { client: true })
const products = useQuery(() => openApi.printProducts, { client: true })
const leave = useLeave()
</script>

<template>
  <DeskPage
    v-slot="{ pet }"
    bare
    wide
    icon="printer"
    :back="`/app/pets/${id}/qr`"
    :title="$t('order.new')"
    :sub="$t('order.new_body')"
  >
    <UiAsync
      :loading="designs.loading.value || products.loading.value"
      :error="designs.error.value ?? products.error.value"
      :empty="products.data.value?.length === 0"
      icon="printer"
      :title="$t('order.no_products')"
      @retry="products.refresh"
    >
      <TagOrder
        :pet="pet"
        :designs="designs.data.value ?? []"
        :products="products.data.value ?? []"
        @saved="leave('/app/orders')"
      />
    </UiAsync>
  </DeskPage>
</template>
