<?php

declare(strict_types=1);

namespace App\Application\Search;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;

final class OfferSearch
{
    public function __construct(private readonly Connection $db)
    {
    }

    /** @return list<array<string, mixed>> */
    public function search(string $query, int $limit, int $offset, ?int $maxPrice = null, ?string $merchant = null): array
    {
        $qb = $this->db->createQueryBuilder()
            ->select('offer_id', 'merchant_id', 'title', 'ean', 'price_minor', 'currency', 'version')
            ->from('search_offers')
            ->orderBy('price_minor', 'ASC')
            ->addOrderBy('offer_id', 'ASC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ('' !== $query) {
            $qb->andWhere('(strpos(lower(title), lower(:query)) > 0 OR ean = :ean)')
                ->setParameter('query', $query)
                ->setParameter('ean', $query);
        }

        if (null !== $maxPrice) {
            $qb->andWhere('price_minor <= :maxPrice')->setParameter('maxPrice', $maxPrice, ParameterType::INTEGER);
        }

        if (null !== $merchant) {
            $qb->andWhere('merchant_id = :merchant')->setParameter('merchant', $merchant);
        }

        return $qb->executeQuery()->fetchAllAssociative();
    }
}
