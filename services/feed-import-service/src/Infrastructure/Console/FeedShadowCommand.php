<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Infrastructure\Import\FeedObjectStorage;
use App\Infrastructure\Import\FeedReader;
use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:feed:shadow', description: 'Initialize storage, submit or validate isolated synthetic feed jobs')]
final class FeedShadowCommand extends Command
{
    private const MERCHANT = '00000000-0000-4000-8000-000000000101';

    public function __construct(private readonly Connection $db, private readonly FeedObjectStorage $storage, private readonly FeedReader $reader)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('action', InputArgument::REQUIRED)
            ->addArgument('file', InputArgument::OPTIONAL);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $action = $input->getArgument('action');
        if ($action === 'init') {
            $this->storage->initialize();
            $output->writeln('Shadow bucket ready.');
            return Command::SUCCESS;
        }
        if ($action === 'submit') {
            $path = (string) $input->getArgument('file');
            $name = basename($path);
            $format = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!is_file($path) || !is_readable($path) || strlen($name)>200 || !in_array($format, ['csv','xml','json'], true)) {
                throw new \InvalidArgumentException('Local readable CSV, XML or JSON file required.');
            }
            $data = file_get_contents($path, false, null, 0, 1048577);
            if ($data === false || strlen($data)<1 || strlen($data)>1048576) {
                throw new \InvalidArgumentException('Feed must be 1 byte to 1 MiB.');
            }
            $bytes = random_bytes(16);
            $bytes[6] = chr((ord($bytes[6]) & 15) | 64);
            $bytes[8] = chr((ord($bytes[8]) & 63) | 128);
            $id = vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
            $key = 'shadow/'.self::MERCHANT.'/'.$id.'.'.$format;
            $this->storage->write($key, $data);
            $this->db->insert('feed_jobs', ['id'=>$id,'merchant_id'=>self::MERCHANT,'filename'=>$name,'format'=>$format,'object_key'=>$key,'checksum'=>hash('sha256',$data),'size_bytes'=>strlen($data)]);
            $output->writeln(json_encode(['id'=>$id,'status'=>'queued'], JSON_THROW_ON_ERROR));
            return Command::SUCCESS;
        }
        if ($action !== 'validate') {
            throw new \InvalidArgumentException('Action must be init, submit or validate.');
        }

        $result = $this->db->transactional(function (Connection $db): array {
            $job = $db->fetchAssociative("SELECT * FROM feed_jobs WHERE status='queued' ORDER BY created_at,id LIMIT 1 FOR UPDATE SKIP LOCKED");
            if ($job === false) {
                return ['processed'=>0];
            }
            // Storage failures roll back, allowing the job to be retried.
            $data = $this->storage->read((string) $job['object_key']);
            $dir = sys_get_temp_dir().'/affiliate-feed-'.bin2hex(random_bytes(16));
            if (!mkdir($dir, 0700)) {
                throw new \RuntimeException('Cannot create temporary directory.');
            }
            $file = $dir.'/feed.'.$job['format'];
            $rows = 0;
            $status = 'validated';
            try {
                if (strlen($data)!==(int)$job['size_bytes'] || !hash_equals((string)$job['checksum'], hash('sha256',$data)) || !mb_check_encoding($data,'UTF-8')) {
                    throw new \InvalidArgumentException('Invalid feed integrity or encoding.');
                }
                if (file_put_contents($file,$data) !== strlen($data)) {
                    throw new \RuntimeException('Cannot write temporary feed.');
                }
                foreach ($this->reader->read($file) as $row) {
                    if ($row === [] || ++$rows > 1000) {
                        throw new \InvalidArgumentException('Invalid row or too many rows.');
                    }
                }
                if ($rows === 0) {
                    throw new \InvalidArgumentException('Empty feed.');
                }
            } catch (\InvalidArgumentException|\JsonException) {
                $status = 'failed';
            } finally {
                if (is_file($file)) {
                    unlink($file);
                }
                rmdir($dir);
            }
            $db->executeStatement('UPDATE feed_jobs SET status=?,row_count=?,finished_at=now() WHERE id=?',[$status,$rows,$job['id']]);
            return ['processed'=>1,'id'=>$job['id'],'status'=>$status,'rows'=>$rows];
        });
        $output->writeln(json_encode($result, JSON_THROW_ON_ERROR));
        return ($result['status'] ?? '') === 'failed' ? Command::FAILURE : Command::SUCCESS;
    }
}
