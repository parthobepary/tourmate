/**
 * The short version of a message shown in the inbox.
 *
 * This mirrors `Message::preview()` on the server, so a message that
 * arrives over the websocket reads the same as one that came with the
 * page. A photo post or a poll has no text of its own, so the inbox needs
 * something to show.
 *
 * @param {object} message The message.
 * @returns {string}
 */
export function messagePreview(message) {
    if (message?.body) {
        // Str::limit() on the server cuts at 60 and appends three dots.
        return message.body.length > 60
            ? `${message.body.slice(0, 60)}...`
            : message.body;
    }

    if (message?.attachments?.length) {
        return 'Sent a photo';
    }

    if (message?.meta?.poll?.question) {
        return message.meta.poll.question;
    }

    return 'Sent a message';
}
