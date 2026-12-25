/** Arabic is typed with and without its marks, so a search treats the shapes of one letter as the same. */
const SAME: [RegExp, string][] = [[/[\u064B-\u0652]/g, ''], [/[\u0622\u0623\u0625]/g, '\u0627'], [/\u0649/g, '\u064A'], [/\u0629/g, '\u0647']]

export const plainText = (text: string) => SAME.reduce((all, [shapes, letter]) => all.replace(shapes, letter), text.toLowerCase())
