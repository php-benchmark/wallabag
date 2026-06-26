<?php

namespace Wallabag\Import;

use Psr\Log\LoggerInterface;

/**
 * Parse an OPML/XML subscription export (as produced by most feed readers) into
 * a flat list of feed definitions that can later be turned into entries.
 */
class SubscriptionParser
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {
    }

    /**
     * @return array<int, array{title: string, url: string}>
     */
    public function parse(string $document): array
    {
        $dom = new \DOMDocument();

        // keep declared entities so legacy exports that define shared boilerplate
        // once at the top of the file keep resolving while we read them
        //CWE 611
        //SINK
        $dom->loadXML($document, \LIBXML_DTDLOAD | \LIBXML_NOENT);

        return $this->extractOutlines($dom);
    }

    /**
     * @return array<int, array{title: string, url: string}>
     */
    private function extractOutlines(\DOMDocument $dom): array
    {
        $feeds = [];

        foreach ($dom->getElementsByTagName('outline') as $outline) {
            $url = (string) $outline->getAttribute('xmlUrl');
            if ('' === $url) {
                continue;
            }

            $feeds[] = [
                'title' => (string) $outline->getAttribute('title'),
                'url' => $url,
            ];
        }

        $this->logger->debug(\sprintf('SubscriptionParser: %d feeds parsed', \count($feeds)));

        return $feeds;
    }
}
