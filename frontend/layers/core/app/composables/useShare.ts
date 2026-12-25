/** The phone's own share sheet, or the link on the clipboard. */
export function useShare() {
  const { say } = useToast()
  const { t } = useI18n()

  return async (title: string, url = location.href) => {
    if (navigator.share) return void await navigator.share({ title, url }).catch(() => null)
    await navigator.clipboard.writeText(url)
    say(t('common.copied'))
  }
}
