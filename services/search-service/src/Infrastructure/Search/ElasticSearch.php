<?php

declare(strict_types=1);

namespace App\Infrastructure\Search;

final class ElasticSearch
{
    private readonly string $indexName;
    private readonly string $alias;

    public function __construct(private readonly string $url, string $mode = 'live')
    {
        if (!in_array($mode, ['live', 'shadow'], true)) {
            throw new \InvalidArgumentException('Invalid search mode.');
        }
        $this->alias = $mode === 'shadow' ? 'affiliate-search-shadow-offers' : 'affiliate-search-offers';
        $this->indexName = $this->alias.'-v1';
    }

    public function enabled(): bool
    {
        return '' !== $this->url;
    }

    /** @param array<string, mixed>|null $body
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, ?array $body = null, int $allowedStatus = 200): array
    {
        if (!$this->enabled()) {
            throw new \RuntimeException('Elasticsearch is disabled.');
        }

        $context = stream_context_create(['http' => [
            'method' => $method,
            'header' => 'Content-Type: application/json',
            'content' => null === $body ? '' : json_encode($body, JSON_THROW_ON_ERROR),
            'timeout' => 3,
            'ignore_errors' => true,
            'follow_location' => 0,
        ]]);
        $raw = @file_get_contents(rtrim($this->url, '/').$path, false, $context, 0, 4194304);
        $status = (int) substr($http_response_header[0] ?? '', 9, 3);
        if (false === $raw || ($status !== $allowedStatus && 201 !== $status)) {
            throw new \RuntimeException('Elasticsearch request failed with status '.$status.'.');
        }

        $data = json_decode($raw, true, 64, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new \RuntimeException('Invalid Elasticsearch response.');
        }

        return $data;
    }

    public function initialize(): void
    {
        try {
            $this->request('GET', '/'.$this->indexName);

            return;
        } catch (\RuntimeException $exception) {
            if ('Elasticsearch request failed with status 404.' !== $exception->getMessage()) {
                throw $exception;
            }
        }

        $this->request('PUT', '/'.$this->indexName, [
            'settings' => ['number_of_shards' => 1, 'number_of_replicas' => 0],
            'mappings' => ['dynamic' => 'strict', 'properties' => [
                'offer_id' => ['type' => 'keyword'],
                'merchant_id' => ['type' => 'keyword'],
                'title' => ['type' => 'text'],
                'title_autocomplete' => ['type' => 'search_as_you_type'],
                'ean' => ['type' => 'keyword'],
                'price_minor' => ['type' => 'integer'],
                'currency' => ['type' => 'keyword'],
                'version' => ['type' => 'integer'],
            ]],
            'aliases' => [$this->alias => new \stdClass()],
        ]);
    }

    /** @param array<string, mixed> $row */
    public function index(array $row): void
    {
        $row['title_autocomplete'] = $row['title'];
        $row['price_minor'] = (int) $row['price_minor'];
        $row['version'] = (int) $row['version'];
        $this->request('PUT', '/'.$this->alias.'/_doc/'.rawurlencode((string) $row['offer_id']).'?version='.$row['version'].'&version_type=external_gte', $row);
    }

    /** @return array<string, mixed> */
    public function search(string $query, int $limit, int $offset, ?int $maxPrice, ?string $merchant): array
    {
        $filters = [];
        if (null !== $maxPrice) {
            $filters[] = ['range' => ['price_minor' => ['lte' => $maxPrice]]];
        }

        if (null !== $merchant) {
            $filters[] = ['term' => ['merchant_id' => $merchant]];
        }

        $must = '' === $query ? [['match_all' => new \stdClass()]] : [['bool' => [
            'should' => [
                ['term' => ['ean' => $query]],
                ['match' => ['title' => ['query' => $query, 'fuzziness' => 'AUTO']]],
                ['multi_match' => ['query' => $query, 'type' => 'bool_prefix', 'fields' => ['title_autocomplete', 'title_autocomplete._2gram', 'title_autocomplete._3gram']]],
            ],
            'minimum_should_match' => 1,
        ]]];

        return $this->request('POST', '/'.$this->alias.'/_search', [
            'query' => ['bool' => ['must' => $must, 'filter' => $filters]],
            'size' => $limit,
            'from' => $offset,
            'track_total_hits' => true,
            '_source' => ['excludes' => ['title_autocomplete']],
            'sort' => [['price_minor' => 'asc'], ['offer_id' => 'asc']],
            'aggs' => [
                'merchants' => ['terms' => ['field' => 'merchant_id', 'size' => 20]],
                'price' => ['stats' => ['field' => 'price_minor']],
            ],
        ]);
    }
}
