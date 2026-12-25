<script setup lang="ts">
definePageMeta({ needs: 'account', layout: 'bare' })
const { plain } = useQrColors()
const { picture } = useSetup()
const { t } = useI18n()
const { params, query } = useRoute()
const id = String(params.id)
const { date, age, weight, area } = useFormat()
const { me } = useSession()
const { data: pet, loading, error, refresh } = useQuery(() => ownerApi.pet(id), { client: true, vital: true })
const designs = useQuery(() => ownerApi.designs(id), { client: true })
const look = computed(() => (designs.data.value?.find(one => one.id === query.design) ?? designs.data.value?.find(one => one.is_main))?.look ?? plain.value)
const vaccines = useQuery(() => careApi('owner', id).records, { client: true, query: () => ({ kind: 'vaccine', per_page: 12 }) })

const TABS = [['tag', 'tag'], ['passport', 'plane']] as const
const tab = useTab(() => TABS.map(([key]) => key))
const tabs = computed(() => TABS.map(([key, icon]) => ({ key, icon, label: t(`print.${key}`) })))
const facts = computed(() => pet.value
  ? [
      [t('pet.code'), pet.value.qr.code],
      [t('filters.species'), [pet.value.species.name, pet.value.breed].filter(Boolean).join(' - ')],
      [t('pet.gender'), pet.value.gender ? t(`pet.${pet.value.gender}`) : ''],
      [t('owner.form.birth'), pet.value.birth_date ? `${date(pet.value.birth_date)} (${age(pet.value.birth_date, pet.value.is_birth_estimated)})` : ''],
      [t('owner.form.chip'), pet.value.microchip_number],
      [t('owner.form.passport'), pet.value.passport_number],
      [t('pet.color'), pet.value.color],
      [t('pet.weight'), pet.value.weight_kg ? weight(pet.value.weight_kg) : ''],
      [t('pet.marks'), pet.value.distinctive_marks],
      [t('pet.allergies'), pet.value.allergies],
      [t('card.owned_by'), me.value?.name],
      [t('profile.area'), area(pet.value.address)],
    ].filter(([, value]) => value) as [string, string][]
  : [])
const print = () => window.print()
usePageSeo(() => ({ title: t('common.print'), hidden: true }))
</script>

<template>
  <UiAsync
    :loading="loading"
    :error="error"
    @retry="refresh"
  >
    <template v-if="pet">
      <div class="flex flex-wrap items-center gap-2 print:hidden">
        <UiButton
          :to="`/app/pets/${id}`"
          tone="soft"
          icon="arrow-left"
          class="rtl:[&_svg]:-scale-x-100"
          :label="$t('common.back')"
        />
        <UiTabs
          v-model="tab"
          :tabs="tabs"
          :label="$t('common.print')"
        />
        <UiButton
          class="ms-auto"
          icon="printer"
          @click="print"
        >
          {{ $t('common.print') }}
        </UiButton>
      </div>
      <div
        v-if="tab === 'tag'"
        class="mx-auto flex max-w-full flex-wrap justify-center gap-8 overflow-x-auto rounded-panel bg-white p-3 md:p-8 print:p-0"
      >
        <!-- Real sizes, so the print fits a collar tag or a card holder without scaling. -->
        <figure
          v-for="size in QR_SIZES[look.shape]"
          :key="size"
          class="flex flex-col items-center gap-2"
        >
          <QrTag
            :value="pet.qr.url"
            :look="look"
            :name="pet.name"
            :icon="pet.species.icon"
            :photo="pet.photo"
            :style="{ width: `${size}mm` }"
          />
          <figcaption class="text-sm text-mute print:hidden">
            {{ $t('print.size', { n: size }) }}
          </figcaption>
        </figure>
        <figure class="flex flex-col items-center gap-2">
          <div class="flex h-[54mm] w-[86mm] max-w-none items-center gap-[4mm] rounded-[4mm] border border-dashed border-edge p-[5mm] text-brand">
            <div class="flex min-w-0 flex-1 flex-col gap-[1.5mm]">
              <img
                :src="picture('mark')"
                alt=""
                class="size-[12mm]"
              >
              <b class="truncate text-[6mm] leading-tight">{{ pet.name }}</b>
              <span class="truncate text-[3.4mm] text-ink">{{ pet.breed ?? pet.species.name }}</span>
              <span class="text-[3mm] text-ink">{{ $t('print.found_me') }}</span>
            </div>
            <div class="w-[34mm] text-center">
              <QrTag
                bare
                :value="pet.qr.url"
                :look="look"
                :name="pet.name"
                :icon="pet.species.icon"
                :photo="pet.photo"
                class="size-[34mm]"
              />
              <bdi
                dir="ltr"
                class="text-[3.6mm] font-extrabold"
              >{{ pet.qr.code }}</bdi>
            </div>
          </div>
          <figcaption class="text-sm text-mute print:hidden">
            {{ $t('print.wallet') }}
          </figcaption>
        </figure>
      </div>
      <article
        v-else
        class="mx-auto flex w-full max-w-4xl flex-col gap-6 rounded-panel bg-white p-6 md:p-10 print:p-0"
      >
        <header class="flex items-center gap-5 border-b-2 border-brand pb-5">
          <PetPhoto
            :pet="pet"
            class="size-28 rounded-tile"
          />
          <div class="flex-1">
            <p class="font-bold text-brand">
              {{ $t('print.passport_title') }}
            </p>
            <h1 class="text-4xl">
              {{ pet.name }}
            </h1>
          </div>
          <QrTag
            bare
            :value="pet.qr.url"
            :look="look"
            :name="pet.name"
            :icon="pet.species.icon"
            :photo="pet.photo"
            class="size-28"
          />
        </header>
        <dl class="grid grid-cols-2 gap-x-8 gap-y-2.5">
          <div
            v-for="[label, value] in facts"
            :key="label"
            class="flex justify-between gap-4 border-b border-line pb-2"
          >
            <dt class="text-mute">
              {{ label }}
            </dt>
            <dd class="text-end font-bold">
              <bdi>{{ value }}</bdi>
            </dd>
          </div>
        </dl>
        <table
          v-if="vaccines.data.value?.length"
          class="w-full text-start"
        >
          <caption class="pb-2 text-start text-xl font-extrabold">
            {{ $t('print.vaccines') }}
          </caption>
          <thead>
            <tr class="border-b-2 border-brand">
              <th
                v-for="head in ['record.title', 'record.on', 'record.next_on', 'pet.vet', 'print.seal']"
                :key="head"
                class="py-2 text-start font-bold"
              >
                {{ $t(head) }}
              </th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="row in vaccines.data.value"
              :key="row.id"
              class="border-b border-line"
            >
              <td class="py-2 font-bold">
                {{ row.title }}
              </td>
              <td>{{ date(row.recorded_on, 'medium') }}</td>
              <td>{{ date(row.next_due_on, 'medium') }}</td>
              <td>{{ row.doctor?.name }}</td>
              <td>{{ row.sealed ? $t('record.sealed') : $t('record.by_owner') }}</td>
            </tr>
          </tbody>
        </table>
        <p class="text-sm text-mute">
          {{ $t('print.note', { date: date(dayFrom()) }) }}
        </p>
      </article>
    </template>
  </UiAsync>
</template>
