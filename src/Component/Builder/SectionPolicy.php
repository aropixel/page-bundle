<?php

namespace Aropixel\PageBundle\Component\Builder;

/**
 * How many sections a page may hold, from `page_builder.max_sections`.
 *
 * Some pages are one band by nature — a footer is one section, however many rows it has. The builder
 * stops offering to add or duplicate a section once the limit is reached, but that is presentation:
 * a payload reaches the server as JSON, and this is where the limit is actually enforced.
 */
class SectionPolicy
{
    /**
     * @param int|null $maxSections null sets no limit
     */
    public function __construct(
        private readonly ?int $maxSections = null,
    ) {
    }

    public function maxSections(): ?int
    {
        return $this->maxSections;
    }

    /**
     * Whether a builder payload holds more sections than the page may.
     *
     * @param array<mixed>|string|null $content The payload, as stored in `jsonContent`
     */
    public function exceedsLimit(array|string|null $content): bool
    {
        if (null === $this->maxSections) {
            return false;
        }

        return $this->countSections($content) > $this->maxSections;
    }

    /**
     * @param array<mixed>|string|null $content
     */
    private function countSections(array|string|null $content): int
    {
        if (\is_string($content)) {
            $content = json_decode($content, true);
        }

        if (!\is_array($content)) {
            return 0;
        }

        $sections = $content['sections'] ?? $content;

        return \is_array($sections) ? \count($sections) : 0;
    }
}
