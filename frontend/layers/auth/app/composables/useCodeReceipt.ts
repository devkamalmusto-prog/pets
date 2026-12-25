import type { CodeReceipt } from '#layers/core/shared/types/people'

/** Where the confirmation code went, carried from the sign-up page to the confirmation page. */
export const useCodeReceipt = () => useState<CodeReceipt | null>('code-receipt', () => null)
