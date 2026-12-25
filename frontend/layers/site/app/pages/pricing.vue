<script setup lang="ts">
/** What the platform costs: the plans, and what can be printed for a collar. */
const { plain } = useQrColors()
const { brand } = useSetup()
const { t } = useI18n()
const { usd, syp } = useFormat()
const { me } = useSession()
const { data: plans } = useQuery(() => openApi.plans)
const { data: products } = useQuery(() => openApi.printProducts)
const { public: { siteUrl } } = useRuntimeConfig()

const offer = (name: string, price: { usd: number, offer_ends_on: string | null }) => ({
  '@type': 'Offer', name, 'price': price.usd, 'priceCurrency': 'USD', 'availability': 'https://schema.org/InStock', 'url': `${siteUrl}/pricing`,
  ...(price.offer_ends_on ? { priceValidUntil: price.offer_ends_on } : {}),
})
usePageSeo(() => ({
  title: t('price.title'),
  description: t('price.description'),
  data: [
    ...(plans.value?.length ? [{ '@type': 'Service', 'name': t('price.service'), 'serviceType': t('price.service'), 'provider': { '@type': 'Organization', 'name': brand.value, 'url': siteUrl }, 'areaServed': 'SY', 'offers': plans.value.map(plan => offer(plan.name, plan.price)) }] : []),
    ...(products.value ?? []).map(product => ({ '@type': 'Product', 'name': product.name, 'description': product.summary, 'image': `${siteUrl}/icon-512.png`, 'offers': offer(product.name, product.price) })),
  ],
}))
const NOTES = [['confirm', 'badge-check'], ['stay', 'shield-check'], ['change', 'arrow-left-right']] as const
</script>

<template>
  <UiPageHead
    :title="$t('price.title')"
    :sub="$t('price.sub')"
    icon="badge-percent"
  />
  <PricePlans :to="plan => plan.is_free ? '/app/pets/new' : `/app/billing/${plan.id}`" />
  <ul class="grid gap-3 md:grid-cols-3">
    <li
      v-for="[key, icon] in NOTES"
      :key="key"
      class="flex items-center gap-3.5 rounded-tile bg-well p-4"
    >
      <UiIcon
        :name="icon"
        :size="40"
        class="text-brand"
      />
      <span><b class="block">{{ $t(`price.note.${key}`) }}</b><span class="text-[0.9375rem]">{{ $t(`price.note.${key}_body`) }}</span></span>
    </li>
  </ul>
  <section
    v-if="products?.length"
    class="flex flex-col gap-4"
  >
    <h2 class="text-3xl">
      {{ $t('order.products_title') }}
    </h2>
    <ul class="grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
      <li
        v-for="product in products"
        :key="product.id"
        class="flex flex-col gap-3 rounded-panel bg-card p-3 line-inset md:p-4"
      >
        <div class="grid h-36 place-items-center rounded-tile bg-page p-3 md:h-44 md:p-4">
          <QrTag
            :value="siteUrl"
            :look="{ ...plain, shape: product.shape }"
            :name="$t('home.sample.cat')"
            icon="cat"
            class="max-h-30 w-full md:max-h-36"
          />
        </div>
        <h3 class="text-lg md:text-xl">
          {{ product.name }}
        </h3>
        <p
          v-if="product.summary"
          class="text-mute max-md:hidden"
        >
          {{ product.summary }}
        </p>
        <p class="mt-auto flex flex-wrap items-baseline gap-2">
          <s
            v-if="product.price.saving > 0"
            class="text-mute"
          >{{ usd(product.price.list_usd) }}</s>
          <b class="text-2xl text-brand">{{ usd(product.price.usd) }}</b>
          <span v-if="product.price.syp !== null">{{ syp(product.price.syp) }}</span>
        </p>
        <UiButton
          :to="me ? '/app' : '/register'"
          tone="soft"
          icon="printer"
        >
          {{ $t('order.new') }}
        </UiButton>
      </li>
    </ul>
  </section>
</template>
