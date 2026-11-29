<?php
declare(strict_types=1);
require dirname(__DIR__).'/vendor/autoload.php';
$root=dirname(__DIR__).'/src';
foreach (['Domain','Application'] as $layer) {
    $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$layer));
    foreach ($iterator as $file) {
        if (!$file->isFile()||$file->getExtension()!=='php') { continue; }
        $code=file_get_contents($file->getPathname());
        if (preg_match('/\b(?:Symfony|Doctrine|Predis|Firebase|Aws|Grpc|Psr)\\\\|AffiliateFlow\\\\Core\\\\(?:Infrastructure|DependencyInjection)\\\\/', $code)
            || ($layer==='Domain'&&str_contains($code,'AffiliateFlow\\Core\\Application\\'))) {
            throw new RuntimeException('Invalid dependency: '.$file->getPathname());
        }
    }
}
echo "Core architecture dependency smoke: OK\n";
