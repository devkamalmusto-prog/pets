/** The moment the page counts from. The browser starts with the server's moment, so both write the same words. */
export const useNow = () => useState<number>('now', Date.now)
