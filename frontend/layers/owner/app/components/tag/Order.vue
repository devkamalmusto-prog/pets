<script setup lang="ts">
import type { Pet } from '#layers/core/shared/types/pets'
import type { PrintProduct, QrDesign } from '#layers/core/shared/types/tags'

/** Three steps: what is printed, where it goes, how it is paid. */
const { plain } = useQrColors()
const props = defineProps<{ pet: Pet, designs: QrDesign[], products: PrintProduct[] }>()
const emit = defineEmits<{ saved: [] }>()
const { t } = useI18n()
const { me } = useSession()
const form = useForm({
  to: () => ownerApi.order,
  initial: () => {
    const { location: _spot, ...place } = addressFields(me.value?.address)
    return {
      product_id: props.products[0]!.id,
      design_id: props.designs[0]?.id ?? null as string | null,
      quantity: 1,
      receiver: me.value?.name ?? '',
      phone: me.value?.phone ?? '',
      ...place,
      notes: '',
      method_id: null as string | null,
      reference: '',
      receipt_id: null as string | null,
    }
  },
  required: ['product_id', 'quantity', 'receiver', 'phone', 'governorate_id', 'address', 'method_id'],
  shape: values => ({ ...values, pet_id: props.pet.id }),
})
const { values } = form
const product = computed(() => props.products.find(one => one.id === values.product_id)!)
const look = computed(() => ({ ...(props.designs.find(one => one.id === values.design_id)?.look ?? plain.value), shape: product.value.shape }))

const step = ref(0)
const steps = computed(() => [{ label: t('order.step_product'), icon: 'printer' }, { label: t('order.step_place'), icon: 'truck' }, { label: t('order.step_pay'), icon: 'credit-card' }])
const FIELDS = [['product_id', 'design_id', 'quantity'], ['receiver', 'phone', 'governorate_id', 'city_id', 'district', 'address', 'notes']]
const ready = computed(() => step.value < 2 ? form.stepReady(FIELDS[step.value]!) : form.ready.value)

async function next() {
  if (step.value < 2) return void step.value++
  if (await form.submit({ title: t('order.ask', { product: product.value.name, name: props.pet.name }), body: t('pay.ask_body'), yes: t('order.yes'), icon: 'printer', tone: 'mint' })) emit('saved')
}
</script>

<template>
  <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)]">
    <section class="flex items-center gap-4 rounded-panel bg-brand p-4 text-white lg:sticky lg:top-24 lg:flex-col lg:items-stretch lg:p-6">
      <div class="grid size-32 shrink-0 place-items-center rounded-tile bg-white/10 p-3 lg:h-64 lg:w-full">
        <QrTag
          :value="pet.qr.url"
          :look="look"
          :name="pet.name"
          :icon="pet.species.icon"
          :photo="pet.photo"
          class="max-h-26 w-full lg:max-h-56"
        />
      </div>
      <div class="min-w-0 flex-1">
        <b class="block text-xl leading-snug">{{ product.name }}</b>
        <p
          v-if="product.summary"
          class="mb-2 text-white/85 max-lg:hidden"
        >
          {{ product.summary }}
        </p>
        <PriceTag :price="product.price" />
      </div>
    </section>
    <UiPanel>
      <UiSteps
        :steps="steps"
        :at="step"
      />
      <UiForm
        :form="form"
        @submit="next"
      >
        <template v-if="step === 0">
          <UiChoice
            name="product_id"
            :columns="2"
            :wide="4"
            :label="$t('order.product')"
            :choices="products.map(one => ({ value: one.id, label: one.name, icon: one.icon }))"
          />
          <TagOptions
            v-if="designs.length"
            bare
            :label="$t('order.design')"
            :options="designs.map(one => ({ value: one.id, look: one.look }))"
            :chosen="values.design_id ?? ''"
            :pet="pet"
            :names="Object.fromEntries(designs.map(one => [one.id, one.name]))"
            @pick="form.change('design_id', $event)"
          />
          <UiCount
            name="quantity"
            :max="20"
            :label="$t('order.quantity')"
          />
        </template>
        <template v-else-if="step === 1">
          <div class="grid gap-x-4 gap-y-1.5 md:grid-cols-2">
            <UiText
              name="receiver"
              icon="user"
              autocomplete="name"
              :length="80"
              :label="$t('order.receiver')"
            />
            <UiText
              name="phone"
              type="tel"
              icon="phone"
              autocomplete="tel"
              :label="$t('order.phone')"
            />
          </div>
          <UiPlace />
          <UiText
            name="notes"
            icon="notebook-pen"
            :length="300"
            :label="$t('order.notes')"
          />
        </template>
        <PayFields
          v-else
          :price="product.price"
          :quantity="Number(values.quantity)"
          :require="form.require"
        />
        <UiActions
          :back="step > 0"
          :icon="step === 2 ? 'printer' : undefined"
          :ready="ready"
          :busy="form.busy.value"
          :label="$t(step === 2 ? 'order.send' : 'common.next')"
          @back="step--"
        />
      </UiForm>
    </UiPanel>
  </div>
</template>
