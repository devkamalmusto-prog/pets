import type { FieldState } from './useForm'

export interface FieldProps {
  /** Name in the surrounding form. Without a form the field works with v-model alone. */
  name?: string
  label?: string
  hint?: string
  icon?: string
  modelValue?: unknown
  disabled?: boolean
}

/** What every input shares: its value, its live check and its message. */
export function useField<T>(props: FieldProps, emit: (event: 'update:modelValue', value: T) => void) {
  const form = props.name ? inject(FORM, null) : null
  const id = useId()
  const status = computed(() => props.name ? form?.status(props.name) : undefined)

  return {
    id,
    value: computed<T>({
      get: () => (form && props.name ? form.values[props.name] : props.modelValue) as T,
      set: (value) => {
        if (form && props.name) form.change(props.name, value)
        emit('update:modelValue', value)
      },
    }),
    state: computed<FieldState>(() => status.value?.state ?? 'idle'),
    message: computed(() => status.value?.message || props.hint || ''),
    required: computed(() => !!props.name && !!form?.isRequired(props.name)),
    inForm: !!form,
    leave: () => props.name && form?.leave(props.name),
  }
}
