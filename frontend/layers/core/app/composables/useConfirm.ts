export type Tone = 'brand' | 'mint' | 'red' | 'amber'

export interface Question {
  title: string
  body?: string
  /** Text of the button that agrees. */
  yes: string
  icon: string
  tone?: Tone
}

interface OpenQuestion extends Question {
  run: () => Promise<unknown>
  settle: (agreed: boolean) => void
}

/** The question on screen. Nothing is added, changed or deleted before it is answered. */
export const useOpenQuestion = () => useState<OpenQuestion | null>('question', () => shallowRef(null))

export function useConfirm() {
  const open = useOpenQuestion()

  /** Asks, then runs the work while the dialog shows progress. False when the person backs out. */
  return (question: Question, run: () => Promise<unknown> = async () => {}) =>
    new Promise<boolean>((settle) => {
      open.value = { ...question, run, settle }
    })
}
