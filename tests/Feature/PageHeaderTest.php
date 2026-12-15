<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The heading of a page, and the column it sits on.
 *
 * The heading lives in the layout's bar and the body lives in the
 * page's own column. When the two are different widths the title
 * floats away from the content it belongs to — a bar twice as wide as
 * the cards under it, with the title stranded at one end and the
 * button at the other.
 *
 * The page says how wide its body is, on the heading, and the layout
 * follows it. These tests hold that in place.
 */
class PageHeaderTest extends TestCase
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
     * Every client file that draws a page heading.
     *
     * @return list<string>
     */
    private function pagesWithAHeading(): array
    {
        $files = [];

        $root = resource_path('js/Pages');

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'vue') {
                continue;
            }

            $source = (string) file_get_contents($file->getPathname());

            if (str_contains($source, '<template #header>')) {
                $files[] = ltrim(str_replace($root, '', $file->getPathname()), '/');
            }
        }

        sort($files);

        return $files;
    }

    /**
     * The heading must be given the width of the page's body.
     *
     * The page's body is the `mx-auto max-w-*` container. The heading
     * has to carry the same width, or the bar is a different width
     * from the content under it.
     */
    public function test_every_heading_carries_the_width_of_its_page(): void
    {
        $offenders = [];

        foreach ($this->pagesWithAHeading() as $file) {
            $source = $this->source('Pages/'.$file);

            // The width of the page's body.
            preg_match('/mx-auto[^\"\n]*?max-w-([a-z0-9]+)/', $source, $body);

            if (! isset($body[1])) {
                // The page has no width-limited body of its own, so
                // the heading is as wide as the nav and that is right.
                continue;
            }

            $width = 'max-w-'.$body[1];

            // The heading inside the header slot.
            if (! preg_match('/<template #header>(.*?)<\/template>/s', $source, $slot)) {
                continue;
            }

            // A page that draws its own heading sets the width on the
            // layout instead, because there is no shared component to
            // put it on.
            if (str_contains($slot[1], '<PageHeader')) {
                if (! str_contains($slot[1], 'width="'.$width.'"')) {
                    $offenders[] = $file.' does not give its heading the width '.$width;
                }

                continue;
            }

            if (! str_contains($source, 'header-width="'.$width.'"')) {
                $offenders[] = $file.' does not give its heading the width '.$width;
            }
        }

        $this->assertSame(
            [],
            $offenders,
            "A heading has to sit on the same column as the content below it:\n"
            .implode("\n", $offenders),
        );
    }

    /**
     * The shared heading must publish the width it was given.
     *
     * The width is declared on the heading and read by the layout, so
     * the bar is drawn at that width.
     */
    public function test_the_shared_heading_publishes_its_width(): void
    {
        $source = $this->source('Components/PageHeader.vue');

        $this->assertStringContainsString(
            "inject('header-width'",
            $source,
            'The heading does not read the width from the layout, so the bar is never told how wide to be.',
        );

        $this->assertStringContainsString(
            'headerWidth.value = props.width;',
            $source,
            'The heading does not give its width to the layout.',
        );
    }

    /**
     * The layout must draw the bar at the width it was given.
     */
    public function test_the_layout_draws_the_bar_at_the_given_width(): void
    {
        $source = $this->source('Layouts/AuthenticatedLayout.vue');

        $this->assertStringContainsString(
            "provide('header-width', headerWidth)",
            $source,
            'The layout does not offer the heading a width to report to.',
        );

        $this->assertStringContainsString(
            ':class="[headerWidth,',
            $source,
            'The layout does not draw the bar at the width it was given.',
        );
    }

    /**
     * The stack at the top of the page must not be cut into bands.
     *
     * The nav, the heading and the message bar each had a rule under
     * them, so the page read as three stacked strips with the content
     * cut off below. The bars are white and the page is off-white, so
     * they are told apart by the colour rather than by a line.
     */
    public function test_the_bars_at_the_top_of_the_page_have_no_rules_under_them(): void
    {
        foreach (['Layouts/AuthenticatedLayout.vue', 'Components/PublicNav.vue'] as $file) {
            $source = $this->source($file);

            $this->assertStringNotContainsString(
                'border-b border-line',
                $source,
                $file.' draws a rule under the bars at the top of the page.',
            );
        }
    }
}
