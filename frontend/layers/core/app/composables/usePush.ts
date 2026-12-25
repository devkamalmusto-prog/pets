import type { PushClient } from '#layers/core/shared/types/people'

/** off: the platform has no push yet. missing: this browser cannot. denied: the person refused. ready: can be turned on. */
export type PushState = 'wait' | 'off' | 'missing' | 'denied' | 'ready' | 'on'

const pushApi = { client: endpoint<PushClient | null>('public/push'), device: endpoint<null>('me/device') }
/** Remembers that the person said yes on this browser, so the next sign-in connects by itself. */
const WISH = 'pety-push'

/** Notifications of this browser through Firebase. Its code travels only when someone turns them on. */
export function usePush() {
  const state = useState<PushState>('push', () => 'wait')
  const { unread, signedIn } = useSession()
  const api = useApi()
  const confirm = useConfirm()
  const { t } = useI18n()
  const { say, explain } = useToast()

  const able = () => 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window
  const client = async () => (await api.get(pushApi.client)).data

  async function look() {
    if (!able()) return void (state.value = 'missing')
    if (Notification.permission === 'denied') return void (state.value = 'denied')
    if (localStorage.getItem(WISH) && Notification.permission === 'granted') return void (state.value = 'on')
    state.value = (await client().catch(() => null))?.web_app_id ? 'ready' : 'off'
  }

  async function connect(quiet: boolean) {
    const config = await client()
    if (!config?.web_app_id) return void (state.value = 'off')
    const [{ initializeApp, getApps }, { getMessaging, getToken }, worker] = await Promise.all([
      import('@firebase/app'), import('@firebase/messaging'), navigator.serviceWorker.register('/push-worker.js'),
    ])
    const app = getApps()[0] ?? initializeApp({ apiKey: config.web_api_key!, projectId: config.project_id!, messagingSenderId: config.sender_id!, appId: config.web_app_id })
    const token = await getToken(getMessaging(app), { vapidKey: config.vapid_key ?? undefined, serviceWorkerRegistration: worker })
    const answer = await api.send('put', pushApi.device, { token, platform: 'web' })
    navigator.serviceWorker.onmessage = () => unread.value++
    localStorage.setItem(WISH, '1')
    state.value = 'on'
    if (!quiet) say(answer.message)
  }

  async function turnOn() {
    await confirm({ title: t('push.on_ask'), body: t('push.on_body'), yes: t('push.on_yes'), icon: 'bell-ring' }, async () => {
      if (await Notification.requestPermission() !== 'granted') return void (state.value = 'denied')
      await connect(false).catch(explain)
    })
  }

  async function turnOff() {
    await confirm({ title: t('push.off_ask'), yes: t('push.off_yes'), icon: 'bell-off', tone: 'red' }, async () => {
      try {
        const answer = await api.send('delete', pushApi.device)
        localStorage.removeItem(WISH)
        state.value = 'ready'
        say(answer.message)
      }
      catch (error) {
        explain(error)
      }
    })
  }

  /** Each sign-in is its own device for the API, so a browser that agreed before connects again. */
  async function keep() {
    if (signedIn.value && able() && localStorage.getItem(WISH) && Notification.permission === 'granted') await connect(true).catch(() => null)
  }

  return { state: readonly(state), look, turnOn, turnOff, keep }
}
