<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The parts of the client that talk to Inertia's router.
 *
 * `router.post` and `router.delete` do not take the same arguments.
 * A POST is `router.post(url, data, options)` and a DELETE is
 * `router.delete(url, options)` — the data argument is not there.
 *
 * So a call written as one name and three arguments drops the options
 * on the DELETE, and the third argument is silently ignored. Every
 * callback in it — `onFinish` above all — never runs.
 */
class RouterVerbTest extends TestCase
{
    /**
     * The source of a client file.
     */
    private function source(string $path): string
    {
        $full = resource_path('js/'.$path);

        $this->assertFileExists($full, "The client file {$path} is missing.");

        return (string) file_get_contents($full);
    }

    /**
     * Every client file that talks to the router.
     *
     * @return list<string>
     */
    private function clientFiles(): array
    {
        $files = [];

        $root = resource_path('js');

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'vue') {
                $files[] = ltrim(str_replace($root, '', $file->getPathname()), '/');
            }
        }

        sort($files);

        return $files;
    }

    /**
     * The arguments of every `router.delete` call in a file.
     *
     * The calls are found by their opening bracket and closed by
     * matching it, so a call is never read as running into the next
     * one. The arguments are then split on the commas that separate
     * them, and not on the ones inside a nested object.
     *
     * @return list<list<string>>
     */
    private function deleteCalls(string $source): array
    {
        $calls = [];
        $offset = 0;

        while (($start = strpos($source, 'router.delete(', $offset)) !== false) {
            $offset = $start + strlen('router.delete(');

            // Walk the arguments, counting the brackets.
            $depth = 1;
            $arguments = '';
            $length = strlen($source);

            for ($i = $offset; $i < $length && $depth > 0; $i++) {
                $character = $source[$i];

                if (in_array($character, ['{', '(', '['], true)) {
                    $depth++;
                }

                if (in_array($character, ['}', ')', ']'], true)) {
                    $depth--;
                }

                if ($depth > 0) {
                    $arguments .= $character;
                }
            }

            $offset = $i;

            $parts = [];
            $depth = 0;
            $current = '';

            foreach (str_split($arguments) as $character) {
                if (in_array($character, ['{', '(', '['], true)) {
                    $depth++;
                }

                if (in_array($character, ['}', ')', ']'], true)) {
                    $depth--;
                }

                if ($character === ',' && $depth === 0) {
                    $parts[] = trim($current);
                    $current = '';

                    continue;
                }

                $current .= $character;
            }

            if (trim($current) !== '') {
                $parts[] = trim($current);
            }

            $calls[] = $parts;
        }

        return $calls;
    }

    /**
     * A DELETE must be given its options as the second argument.
     *
     * The third argument is dropped, so a `router.delete(url, {}, {...})`
     * loses every callback in it — and the button that was waiting for
     * `onFinish` never comes back.
     */
    public function test_no_delete_passes_its_options_in_a_third_argument(): void
    {
        $offenders = [];

        foreach ($this->clientFiles() as $file) {
            $source = $this->source($file);

            // The comments talk about `router.delete` as well, so they
            // are taken out before the calls are counted.
            $source = preg_replace('#//.*$#m', '', $source);
            $source = preg_replace('#/\*.*?\*/#s', '', $source);

            foreach ($this->deleteCalls($source) as $arguments) {
                if (count($arguments) > 2) {
                    $offenders[] = $file.' passes '.count($arguments).' arguments to router.delete';
                }
            }
        }

        $this->assertSame(
            [],
            $offenders,
            "A DELETE takes its options as the second argument — the third is dropped, so its callbacks never run:\n"
            .implode("\n", $offenders),
        );
    }

    /**
     * The like button must call the two verbs separately.
     *
     * Called through one name, the DELETE loses its options and the
     * button stays disabled for good: like, unlike, and then the next
     * like never happens.
     */
    public function test_the_like_button_calls_the_two_verbs_separately(): void
    {
        $source = $this->source('Pages/TravelPosts/Partials/PostCard.vue');

        $this->assertStringContainsString(
            "router.post(route('posts.like', props.post.id), { reaction: next }, options)",
            $source,
            'The like does not go through router.post with its options.',
        );

        $this->assertStringContainsString(
            "router.delete(route('posts.unlike', props.post.id), options)",
            $source,
            'The unlike does not go through router.delete with its options.',
        );

        // The one-name form is the bug: the two verbs take the options
        // in different places, so they cannot share a call.
        $this->assertStringNotContainsString(
            "router[liked.value ? 'post' : 'delete']",
            $source,
            'The like and the unlike are called through one name, so the unlike loses its options.',
        );
    }

    /**
     * The button must be released when the request finishes.
     *
     * `busy` is what disables it, so a request that never reports
     * itself finished leaves the button dead.
     */
    public function test_the_like_button_is_released_when_the_request_finishes(): void
    {
        $source = $this->source('Pages/TravelPosts/Partials/PostCard.vue');

        $this->assertStringContainsString(
            'onFinish: () => {',
            $source,
            'The like has no onFinish, so the button never comes back.',
        );

        $this->assertStringContainsString(
            'busy.value = false;',
            $source,
            'The like does not release the button when it finishes.',
        );
    }
}
