/**
 * The colour a room gets when it has no photo of its own.
 *
 * Facebook gives every conversation a coloured avatar so two rooms are
 * never confused at a glance. The colour here is derived from the room
 * id, so a room keeps the same colour on every device and every visit —
 * it is never stored, and it never drifts.
 *
 * The names are the Tailwind colour scales in `tailwind.config.js`. The
 * class names are written out in full on purpose: Tailwind scans the
 * source for whole class names, so a class assembled from a string at
 * runtime is never emitted and the element renders with no colour.
 */
const PALETTE = [
    {
        name: 'sky',
        bg: 'bg-sky-500',
        text: 'text-white',
        soft: 'bg-sky-100',
        ring: 'ring-sky-100',
        wash: 'from-sky-200 via-sky-100 to-surface-sunken',
        tint: 'bg-sky-50',
        bloom: 'bg-sky-400',
        accent: 'text-sky-600',
        bar: 'bg-sky-500',
    },
    {
        name: 'violet',
        bg: 'bg-violet-500',
        text: 'text-white',
        soft: 'bg-violet-100',
        ring: 'ring-violet-100',
        wash: 'from-violet-200 via-violet-100 to-surface-sunken',
        tint: 'bg-violet-50',
        bloom: 'bg-violet-400',
        accent: 'text-violet-600',
        bar: 'bg-violet-500',
    },
    {
        name: 'emerald',
        bg: 'bg-emerald-500',
        text: 'text-white',
        soft: 'bg-emerald-100',
        ring: 'ring-emerald-100',
        wash: 'from-emerald-200 via-emerald-100 to-surface-sunken',
        tint: 'bg-emerald-50',
        bloom: 'bg-emerald-400',
        accent: 'text-emerald-600',
        bar: 'bg-emerald-500',
    },
    {
        name: 'amber',
        bg: 'bg-amber-500',
        text: 'text-white',
        soft: 'bg-amber-100',
        ring: 'ring-amber-100',
        wash: 'from-amber-200 via-amber-100 to-surface-sunken',
        tint: 'bg-amber-50',
        bloom: 'bg-amber-400',
        accent: 'text-amber-600',
        bar: 'bg-amber-500',
    },
    {
        name: 'rose',
        bg: 'bg-rose-500',
        text: 'text-white',
        soft: 'bg-rose-100',
        ring: 'ring-rose-100',
        wash: 'from-rose-200 via-rose-100 to-surface-sunken',
        tint: 'bg-rose-50',
        bloom: 'bg-rose-400',
        accent: 'text-rose-600',
        bar: 'bg-rose-500',
    },
    {
        name: 'teal',
        bg: 'bg-teal-500',
        text: 'text-white',
        soft: 'bg-teal-100',
        ring: 'ring-teal-100',
        wash: 'from-teal-200 via-teal-100 to-surface-sunken',
        tint: 'bg-teal-50',
        bloom: 'bg-teal-400',
        accent: 'text-teal-600',
        bar: 'bg-teal-500',
    },
    {
        name: 'indigo',
        bg: 'bg-indigo-500',
        text: 'text-white',
        soft: 'bg-indigo-100',
        ring: 'ring-indigo-100',
        wash: 'from-indigo-200 via-indigo-100 to-surface-sunken',
        tint: 'bg-indigo-50',
        bloom: 'bg-indigo-400',
        accent: 'text-indigo-600',
        bar: 'bg-indigo-500',
    },
    {
        name: 'pink',
        bg: 'bg-pink-500',
        text: 'text-white',
        soft: 'bg-pink-100',
        ring: 'ring-pink-100',
        wash: 'from-pink-200 via-pink-100 to-surface-sunken',
        tint: 'bg-pink-50',
        bloom: 'bg-pink-400',
        accent: 'text-pink-600',
        bar: 'bg-pink-500',
    },
];

/**
 * The colours of one room.
 *
 * @param {number|string|undefined|null} id  The room's id.
 * @returns {object}
 */
export function avatarColor(id) {
    const numeric = Number(id);

    // A room with no usable id falls back to the first colour rather
    // than to an undefined one, which would leave the avatar blank.
    const index = Number.isFinite(numeric) && numeric > 0
        ? (numeric - 1) % PALETTE.length
        : 0;

    return PALETTE[index];
}

/**
 * The colour of a conversation. Both a group room and a direct chat are
 * keyed on the id they already have.
 *
 * @param {object} conversation  The room as the inbox sends it.
 * @returns {object}
 */
export function conversationColor(conversation) {
    return avatarColor(conversation?.id);
}
