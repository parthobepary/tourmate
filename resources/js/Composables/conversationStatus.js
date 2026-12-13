/**
 * How a conversation reads on screen.
 *
 * The same two labels were written out as string literals in several
 * places, which is how a room ends up called "Group" in the inbox and
 * "Trip group" in the room itself.
 */

export const CONVERSATION_GROUP = 'group';

export const CONVERSATION_DIRECT = 'direct';

/**
 * The label a conversation type is shown under.
 */
export const typeLabels = {
    [CONVERSATION_GROUP]: 'Group',
    [CONVERSATION_DIRECT]: 'Direct',
};

/**
 * Whether a conversation is a group.
 *
 * @param {{ type?: string }|null|undefined} conversation
 * @returns {boolean}
 */
export function isGroup(conversation) {
    return conversation?.type === CONVERSATION_GROUP;
}

/**
 * The label for a conversation type.
 *
 * @param {string|undefined|null} type
 * @returns {string}
 */
export function typeLabel(type) {
    return typeLabels[type] ?? 'Direct';
}

/**
 * The line under a room's name.
 *
 * The type is already shown as a pill beside it, so this says what the
 * room is about instead. A group with no travellers yet says so plainly
 * rather than calling one person a group of one.
 *
 * @param {{ type?: string, member_count?: number }|null|undefined} conversation
 * @returns {string}
 */
export function roomMeta(conversation) {
    if (! isGroup(conversation)) {
        return 'A conversation with one person';
    }

    const count = conversation?.member_count ?? 0;

    if (count <= 1) {
        return 'Your trip — waiting for travellers';
    }

    return count === 2 ? 'You and one traveller' : `You and ${count - 1} travellers`;
}

/**
 * The colour of a day bucket in the inbox.
 *
 * Each bucket gets its own, so the list reads as a set of bands rather
 * than one long white column.
 */
export const groupTones = {
    unread: 'bg-brand-600 text-white',
    today: 'bg-sky-100 text-sky-600',
    yesterday: 'bg-violet-100 text-violet-600',
    earlier: 'bg-surface-sunken text-ink-muted',
};

/**
 * The colour of a day bucket, falling back to the quietest one.
 *
 * @param {string|undefined|null} key
 * @returns {string}
 */
export function groupTone(key) {
    return groupTones[key] ?? groupTones.earlier;
}
