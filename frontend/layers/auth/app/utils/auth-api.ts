import type { Account } from '#layers/core/shared/types/people'

export const authApi = {
  login: endpoint<{ user: Account }>('auth/login'),
  register: endpoint<{ user: Account }>('auth/register'),
  verify: endpoint<Account>('auth/verify'),
  resend: endpoint<null>('auth/verify/resend'),
  forgot: endpoint<null>('auth/forgot'),
  reset: endpoint<null>('auth/reset'),
}
