/**
 * The reactions a post can have, in the order the picker shows them.
 *
 * The keys are the ones in PostLike::REACTIONS on the server.
 */
export const reactions = [
    { key: 'like', label: 'Like', text: '!text-brand-600' },
    { key: 'love', label: 'Love', text: '!text-rose-600' },
    { key: 'care', label: 'Care', text: '!text-amber-600' },
    { key: 'haha', label: 'Haha', text: '!text-amber-600' },
    { key: 'wow', label: 'Wow', text: '!text-amber-600' },
    { key: 'sad', label: 'Sad', text: '!text-amber-600' },
    { key: 'angry', label: 'Angry', text: '!text-orange-600' },
];

export function findReaction(key) {
    return reactions.find((reaction) => reaction.key === key) ?? null;
}
