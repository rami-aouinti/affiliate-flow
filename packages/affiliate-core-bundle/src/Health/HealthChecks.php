<?php

declare(strict_types=1);

namespace AffiliateFlow\Core\Health;

final class HealthChecks
{
    public function check(array $checks): array
    {
        $results=[];
        foreach ($checks as $name=>$check) {
            try { $results[$name]=$check()===true?'up':'down'; }
            catch (\Throwable) { $results[$name]='down'; }
        }
        return ['status'=>in_array('down',$results,true)?'down':'up','checks'=>$results];
    }
}
