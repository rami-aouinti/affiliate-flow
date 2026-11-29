<?php

declare(strict_types=1);

namespace App\Application\Catalog;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

final class CatalogQuery
{
    public function __construct(private readonly Connection $db)
    {
    }

    /** @return list<array<string, mixed>> */
    public function offers(string $merchant, string $query, int $limit, int $offset, ?int $maxPrice): array
    {
        $qb = $this->db->createQueryBuilder()
            ->select('id', 'merchant_id', 'external_id', 'title', 'ean', 'price_minor', 'currency', 'destination_url', 'version')
            ->from('offers')
            ->where('merchant_id = :merchant')
            ->setParameter('merchant', $merchant)
            ->orderBy('price_minor', 'ASC')
            ->addOrderBy('id', 'ASC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($query !== '') {
            $qb->andWhere('(strpos(lower(title), lower(:query)) > 0 OR ean = :ean OR external_id = :external)')
                ->setParameter('query', $query)
                ->setParameter('ean', $query)
                ->setParameter('external', $query);
        }
        if ($maxPrice !== null) {
            $qb->andWhere('price_minor <= :max')->setParameter('max', $maxPrice, ParameterType::INTEGER);
        }

        return $qb->executeQuery()->fetchAllAssociative();
    }

    /** @return array<string, mixed>|false */
    public function offer(string $merchant, string $id): array|false
    {
        return $this->db->fetchAssociative('SELECT id,merchant_id,external_id,title,ean,price_minor,currency,destination_url,version FROM offers WHERE merchant_id=? AND id=?', [$merchant, $id]);
    }

    /** @return list<array<string, mixed>> */
    public function history(string $merchant, string $id): array
    {
        return $this->db->fetchAllAssociative(
            'SELECT h.offer_id,h.version,h.ean,h.price_minor,h.currency,h.observed_at FROM offer_price_history h JOIN offers o ON o.id=h.offer_id WHERE o.merchant_id=? AND o.id=? ORDER BY h.version DESC LIMIT 500',
            [$merchant, $id]
        );
    }
}
