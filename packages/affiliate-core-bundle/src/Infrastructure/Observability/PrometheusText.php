<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Infrastructure\Observability;

final class PrometheusText
{
    public static function render(array $samples): string
    {
        $body='';
        foreach ($samples as $name=>[$type,$value]) {
            if (!preg_match('/^[a-zA-Z_:][a-zA-Z0-9_:]*$/D',$name)||!in_array($type,['counter','gauge'],true)||(!is_int($value)&&!is_float($value))||!is_finite((float)$value)) {
                throw new \InvalidArgumentException('Invalid metric.');
            }
            $body.="# TYPE $name $type\n$name $value\n";
        }
        return $body;
    }
}
