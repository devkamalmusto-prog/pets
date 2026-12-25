<template>
  <UiEmpty
    icon="lock"
    :title="$t('vet.closed')"
    :body="$t('vet.closed_body')"
  >
    <UiButton
      to="/vet/open"
      icon="key-round"
    >
      {{ $t('vet.open_file') }}
    </UiButton>
  </UiEmpty>
</template>
