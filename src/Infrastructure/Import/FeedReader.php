<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

final class FeedReader
{
    /** @return iterable<array<string, mixed>> */
    public function read(string $path): iterable
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new \InvalidArgumentException('Local readable file required.');
        }

        yield from match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'csv' => $this->csv($path),
            'json' => $this->json($path),
            'xml' => $this->xml($path),
            default => throw new \InvalidArgumentException('Unsupported feed format.'),
        };
    }

    /** @return iterable<array<string, mixed>> */
    private function csv(string $path): iterable
    {
        $file = fopen($path, 'rb');
        if (false === $file) {
            throw new \InvalidArgumentException('Cannot open feed.');
        }

        try {
            $header = ['externalId', 'title', 'ean', 'priceMinor', 'currency', 'destinationUrl'];
            if ($header !== fgetcsv($file, 0, ',', '"', '')) {
                throw new \InvalidArgumentException('Invalid CSV header.');
            }

            while (false !== ($row = fgetcsv($file, 0, ',', '"', ''))) {
                yield 6 === count($row) ? $this->normalize(array_combine($header, $row)) : [];
            }
        } finally {
            fclose($file);
        }
    }

    /** @return iterable<array<string, mixed>> */
    private function json(string $path): iterable
    {
        $size = filesize($path);
        if (false === $size || $size > 10485760) {
            throw new \InvalidArgumentException('JSON feed exceeds 10 MiB.');
        }

        $content = file_get_contents($path);
        if (false === $content) {
            throw new \InvalidArgumentException('Cannot read JSON feed.');
        }

        $rows = json_decode($content, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($rows) || !array_is_list($rows)) {
            throw new \InvalidArgumentException('JSON feed must be a list.');
        }

        foreach ($rows as $row) {
            yield is_array($row) ? $this->normalize($row) : [];
        }
    }

    /** @return iterable<array<string, mixed>> */
    private function xml(string $path): iterable
    {
        $reader = new \XMLReader();
        if (!$reader->open($path, null, LIBXML_NONET)) {
            throw new \InvalidArgumentException('Cannot open XML feed.');
        }

        try {
            while ($reader->read()) {
                if (\XMLReader::DOC_TYPE === $reader->nodeType) {
                    throw new \InvalidArgumentException('XML DTD forbidden.');
                }

                if (\XMLReader::ELEMENT !== $reader->nodeType || 'offer' !== $reader->name) {
                    continue;
                }

                $node = $reader->expand();
                if (!$node instanceof \DOMElement) {
                    yield [];
                    continue;
                }

                $row = [];
                foreach ($node->childNodes as $child) {
                    if ($child instanceof \DOMElement) {
                        $row[$child->tagName] = $child->textContent;
                    }
                }

                yield $this->normalize($row);
            }
        } finally {
            $reader->close();
        }
    }

    /** @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function normalize(array $row): array
    {
        $price = $row['priceMinor'] ?? null;
        if (is_string($price) && ctype_digit($price) && strlen($price) <= 10) {
            $row['priceMinor'] = (int) $price;
        }

        if ('' === ($row['ean'] ?? null)) {
            $row['ean'] = null;
        }

        return $row;
    }
}
