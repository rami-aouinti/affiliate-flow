<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use AffiliateFlow\Core\EventIdentifier;
use App\Application\Feed\MerchantFeedJobs;
use App\Infrastructure\Security\FeedAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class MerchantFeedController
{
    public function __construct(private readonly FeedAuthorization $auth, private readonly MerchantFeedJobs $jobs)
    {
    }

    #[Route('/api/v1/feeds', methods:['GET','POST'])]
    public function feeds(Request $request): JsonResponse
    {
        $merchant = $this->auth->requireMerchant($request,$request->isMethod('POST')?'feeds:write':'feeds:read');
        if ($request->isMethod('GET')) {
            return new JsonResponse(['items'=>$this->jobs->list($merchant)],200,['Cache-Control'=>'no-store']);
        }
        $id = $request->headers->get('Idempotency-Key','');
        if (!EventIdentifier::valid($id) || $request->getContentTypeFormat()!=='json' || strlen($request->getContent())>7340032) {
            throw new BadRequestHttpException('Invalid JSON or idempotency key.');
        }
        try {
            $body = $request->toArray();
        } catch (\Symfony\Component\HttpFoundation\Exception\JsonException) {
            throw new BadRequestHttpException('Invalid JSON.');
        }
        if (count($body)!==2 || !is_string($body['filename']??null) || !is_string($body['content']??null)) {
            throw new BadRequestHttpException('Filename and content required.');
        }

        return new JsonResponse($this->jobs->submit($merchant,$id,$body['filename'],$body['content']),202,['Cache-Control'=>'no-store']);
    }

    #[Route('/api/v1/feeds/{id}', methods:['GET'])]
    public function detail(Request $request,string $id): JsonResponse
    {
        $merchant = $this->auth->requireMerchant($request,'feeds:read');
        if (!EventIdentifier::valid($id)) {
            throw new NotFoundHttpException();
        }
        return new JsonResponse($this->jobs->detail($merchant,$id),200,['Cache-Control'=>'no-store']);
    }
}
