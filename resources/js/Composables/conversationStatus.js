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
