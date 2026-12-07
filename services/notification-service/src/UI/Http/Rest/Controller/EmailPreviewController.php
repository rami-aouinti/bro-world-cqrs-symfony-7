<?php

declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Notification\Application\TransactionalEmailLibrary;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLATFORM_ADMIN')]
final readonly class EmailPreviewController
{
    public function __construct(private string $shopOrigin)
    {
    }

    #[Route('/notifications/templates/preview', methods: ['GET'])]
    public function preview(Request $request): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        try {
            $type = $request->query->getString('type', 'invoice');
            $locale = $request->query->getString('locale', 'en');
            if (!in_array($locale, ['en', 'de', 'fr', 'ar'], true)) {
                throw new \InvalidArgumentException('Unsupported preview locale');
            }
            $reference = in_array($type, ['payment', 'invoice'], true) ? 'INV-DEMO-001' : 'ORD-DEMO-001';
            $template = TransactionalEmailLibrary::render($type, $locale, $this->shopOrigin, $reference);
            return new JsonResponse($template + [
                'type' => $type,
                'locale' => $locale,
                'reference' => $type === 'welcome' ? null : $reference,
                'preview_only' => true,
                'attachment_expected' => in_array($type, ['payment', 'invoice'], true),
            ], 200, $headers);
        } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\BadRequestException) {
            return new JsonResponse(['error' => 'Invalid preview parameters'], 400, $headers);
        } catch (\RuntimeException) {
            return new JsonResponse(['error' => 'Email preview unavailable'], 503, $headers);
        }
    }
}
