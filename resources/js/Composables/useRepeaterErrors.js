/**
 * The server's errors, grouped by the section they belong to.
 *
 * Laravel's error keys are dotted and positional — `checklist.0.title` —
 * so each section's errors are collected by their prefix and the
 * positional part is kept for the row that owns them.
 */
export function useRepeaterErrors(errors) {
    function forSection(prefix) {
        const collected = {};

        Object.entries(errors.value ?? {}).forEach(([key, message]) => {
            if (! key.startsWith(`${prefix}.`)) {
                return;
            }

            const rest = key.slice(prefix.length + 1);
            const [index, field] = rest.split('.');
            const row = Number(index);

            if (! Number.isInteger(row) || ! field) {
                return;
            }

            if (! collected[row]) {
                collected[row] = {};
            }

            collected[row][field] = message;
        });

        return collected;
    }

    return { forSection };
}
