<?php

declare(strict_types=1);

namespace App\Presentation\Http;

use App\Application\Tracking\TrackingService;
use App\Infrastructure\Security\PartnerAuthorization;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TrackingController
{
    public function __construct(
        private readonly PartnerAuthorization $authorization,
        private readonly TrackingService $tracking,
    ) {
    }

    #[Route('/api/v1/tracking-links', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $publisher = $this->authorization->resolve($request, 'publisher', 'tracking:write');
        if (null === $publisher) {
            return new JsonResponse(['detail' => 'Invalid publisher API key.'], 401);
        }

        $data = json_decode($request->getContent(), true);
        $offer = is_array($data) ? ($data['offerId'] ?? null) : null;
        $campaign = is_array($data) ? ($data['campaignId'] ?? null) : null;
        $pattern = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD';
        if (!is_string($offer) || !is_string($campaign) || !preg_match($pattern, $offer) || !preg_match($pattern, $campaign)) {
            return new JsonResponse(['detail' => 'Valid offerId and campaignId required.'], 400);
        }

        try {
            return new JsonResponse($this->tracking->createLink($publisher, $offer, $campaign), 201, ['Cache-Control' => 'no-store']);
        } catch (\DomainException $exception) {
            return new JsonResponse(['detail' => $exception->getMessage()], 404);
        }
    }

    #[Route('/r/{token}', requirements: ['token' => '[a-z0-9.-]{101}'], methods: ['GET'])]
    public function redirect(Request $request, string $token): Response
    {
        if (!$request->isMethod('GET')) {
            return new Response('', 405, ['Allow' => 'GET']);
        }

        try {
            $click = $this->tracking->record($token);
        } catch (\DomainException) {
            return new JsonResponse(['detail' => 'Tracking link unavailable.'], 404, ['Cache-Control' => 'no-store']);
        } catch (\Doctrine\DBAL\Exception) {
            return new JsonResponse(['detail' => 'Click recording unavailable.'], 503, ['Cache-Control' => 'no-store']);
        }

        return new RedirectResponse($click['destination'], 302, [
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
            'X-Click-Id' => $click['clickId'],
        ]);
    }
}
