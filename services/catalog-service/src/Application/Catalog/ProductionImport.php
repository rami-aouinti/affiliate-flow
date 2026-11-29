<?php

declare(strict_types=1);

namespace App\Application\Catalog;

use Doctrine\DBAL\Connection;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

final class ProductionImport
{
    private const SHADOW = '00000000-0000-4000-8000-000000000101';

    public function __construct(private readonly Connection $db, private readonly CatalogService $catalog)
    {
    }

    /** @param list<mixed> $rows
     * @return array<string,mixed>
     */
    public function execute(string $merchant, string $job, string $hash, array $rows): array
    {
        if ($merchant === self::SHADOW) {
            throw new BadRequestHttpException('Shadow merchant is not permitted.');
        }
        if (!array_is_list($rows) || count($rows) < 1 || count($rows) > 1000) {
            throw new BadRequestHttpException('Expected 1 to 1000 rows.');
        }

        return $this->db->transactional(function (Connection $db) use ($merchant, $job, $hash, $rows): array {
            if ('active' !== $db->fetchOne('SELECT mode FROM catalog_import_control WHERE singleton=true FOR SHARE')) {
                throw new ServiceUnavailableHttpException(60, 'Catalog write ownership not activated.');
            }
            // Serialize all imports for a tenant, including receipt creation.
            if (false === $db->fetchOne('SELECT id FROM merchants WHERE id=? FOR UPDATE', [$merchant])) {
                throw new ServiceUnavailableHttpException(60, 'Merchant reference not synchronized.');
            }
            $receipt = $db->fetchAssociative('SELECT request_hash,result FROM catalog_import_receipts WHERE merchant_id=? AND job_id=?', [$merchant,$job]);
            if ($receipt !== false) {
                if (!hash_equals((string)$receipt['request_hash'], $hash)) {
                    throw new ConflictHttpException('Idempotency key already used with another payload.');
                }

                return json_decode((string)$receipt['result'], true, 64, JSON_THROW_ON_ERROR);
            }
            $accepted = $rejected = 0;
            $errors = [];
            $seen = [];
            foreach ($rows as $i => $row) {
                try {
                    if (!is_array($row) || !is_string($row['externalId'] ?? null)) {
                        throw new \InvalidArgumentException('Invalid offer fields.');
                    }
                    $external = trim($row['externalId']);
                    if (isset($seen[$external])) {
                        throw new \InvalidArgumentException('Duplicate external ID.');
                    }
                    $this->catalog->upsert($merchant, $row);
                    $seen[$external] = true;
                    ++$accepted;
                } catch (\InvalidArgumentException) {
                    ++$rejected;
                    if (count($errors) < 100) {
                        $errors[] = ['row'=>$i+1,'code'=>'INVALID_OR_DUPLICATE_OFFER'];
                    }
                }
            }
            $result = ['jobId'=>$job,'status'=>$rejected===0?'imported':($accepted===0?'failed':'partial'),'accepted'=>$accepted,'rejected'=>$rejected,'errors'=>$errors];
            $db->insert('catalog_import_receipts', ['merchant_id'=>$merchant,'job_id'=>$job,'request_hash'=>$hash,'result'=>json_encode($result, JSON_THROW_ON_ERROR)]);

            return $result;
        });
    }

    /** @return array<string,mixed> */
    public function receipt(string $merchant, string $job): array
    {
        $result = $this->db->fetchOne('SELECT result FROM catalog_import_receipts WHERE merchant_id=? AND job_id=?', [$merchant,$job]);
        if ($result === false) {
            throw new NotFoundHttpException('Import not found.');
        }

        return json_decode((string)$result, true, 64, JSON_THROW_ON_ERROR);
    }
}
