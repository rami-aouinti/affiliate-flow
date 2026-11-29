<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Persistence;

use AffiliateFlow\Core\Application\Port\IdempotencyStore;
use AffiliateFlow\Core\Domain\Exception\IdempotencyConflict;
use AffiliateFlow\Core\Domain\Identity\Uuid;
use Doctrine\DBAL\Connection;

final readonly class DbalIdempotencyStore implements IdempotencyStore
{
    public function __construct(private Connection $db) {}
    public function execute(string $tenant,string $operation,string $key,string $hash,callable $work): array
    {
        if (!Uuid::valid($tenant)||$operation===''||strlen($operation)>120||$key===''||strlen($key)>128||!preg_match('/^[a-f0-9]{64}$/D',$hash)) {
            throw new \InvalidArgumentException('Invalid idempotency request.');
        }
        return $this->db->transactional(function(Connection $db)use($tenant,$operation,$key,$hash,$work): array {
            $db->executeStatement("SET LOCAL lock_timeout='5s'");
            $db->executeStatement('SELECT pg_advisory_xact_lock(hashtextextended(CAST(? AS text),0))',[json_encode([$tenant,$operation,$key],JSON_THROW_ON_ERROR)]);
            $row=$db->fetchAssociative('SELECT request_hash,response FROM core_idempotency WHERE tenant_id=? AND operation=? AND request_key=?',[$tenant,$operation,$key]);
            if ($row!==false) {
                if (!hash_equals((string)$row['request_hash'],$hash)) { throw new IdempotencyConflict('Request key already used with different content.'); }
                return json_decode((string)$row['response'],true,64,JSON_THROW_ON_ERROR);
            }
            $result=$work();
            if (!is_array($result)) { throw new \UnexpectedValueException('Expected JSON result array.'); }
            $json=json_encode($result,JSON_THROW_ON_ERROR);
            if (strlen($json)>1048576) { throw new \LengthException('Idempotency result too large.'); }
            $db->insert('core_idempotency',['tenant_id'=>$tenant,'operation'=>$operation,'request_key'=>$key,'request_hash'=>$hash,'response'=>$json]);
            return $result;
        });
    }
}
