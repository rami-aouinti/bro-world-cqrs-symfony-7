<?php
declare(strict_types=1);

namespace UI\Http\Rest\Controller;

use App\Blog\Application\{BlogQueries, ChangePage, ChangePageHandler, PageInput};
use App\Blog\Domain\PageEventType;
use App\Blog\Infrastructure\LegacyFooterStore;
use BroWorld\Core\Security\TokenUser;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\HttpFoundation\{JsonResponse, Request, Response};
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final readonly class BlogController
{
    public function __construct(
        private BlogQueries $queries,
        private ChangePageHandler $change,
        private LegacyFooterStore $footer,
        private \App\Blog\Application\PublicationSchedule $schedule,
    ) {}

    #[Route('/blog/public/pages', methods: ['GET'])]
    public function pages(Request $request): JsonResponse
    {
        return $this->cached($request, ['items' => $this->queries->publicPages()]);
    }

    #[Route('/blog/public/pages/{slug}', methods: ['GET'])]
    public function page(string $slug, Request $request): JsonResponse
    {
        $page = $this->queries->publicPage($slug);

        return $page ? $this->cached($request, $page) : new JsonResponse(['error' => 'Page not found'], 404);
    }

    #[Route('/blog/public/footer', methods: ['GET'])]
    public function publicFooter(Request $request): JsonResponse
    {
        return $this->cached($request, ['pages' => $this->queries->publicPages(), 'settings' => $this->footer->footer()['settings']]);
    }

    #[Route('/blog/public/pages/{slug}/interactions', methods: ['POST'])]
    public function interaction(string $slug, Request $request): Response
    {
        if (strlen($request->getContent()) > 128 || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug) || strlen($slug) > 120) {
            return new JsonResponse(['error' => 'Invalid event'], 400);
        }
        try {
            $input = $request->toArray();
            if (count($input) !== 1 || !is_string($input['type'] ?? null)) {
                return new JsonResponse(['error' => 'Invalid event'], 400);
            }
            $this->queries->recordEditorialInteraction($slug, $input['type']);
            return new Response(status: 204, headers: ['Cache-Control' => 'no-store']);
        } catch (\InvalidArgumentException|\Symfony\Component\HttpFoundation\Exception\JsonException) {
            return new JsonResponse(['error' => 'Invalid event'], 400);
        }
    }

    #[Route('/blog/admin/editorial-metrics', methods: ['GET'])]
    public function editorialMetrics(Request $request): Response
    {
        $days = max(1, min(90, $request->query->getInt('days', 30)));
        return $this->respond(fn () => ['days' => $days, 'items' => $this->queries->editorialMetrics($days), 'series' => $this->queries->editorialSeries($days)]);
    }

    #[Route('/blog/admin/pages', methods: ['GET'])]
    public function adminPages(Request $request): Response
    {
        return $this->respond(fn () => $this->queries->adminPages(
            max(1, min(10000, $request->query->getInt('page', 1))),
            mb_substr(trim($request->query->getString('q')), 0, 120),
            $request->query->getString('status'),
        ));
    }

    #[Route('/blog/admin/pages/{id}/history', methods: ['GET'])]
    public function history(string $id, Request $request): Response
    {
        return $this->respond(fn () => ['items' => $this->queries->history($id, $request->query->getInt('before', PHP_INT_MAX))]);
    }

    #[Route('/blog/admin/pages', methods: ['POST'])]
    #[Route('/blog/admin/pages/{id}', methods: ['PUT'])]
    public function save(Request $request, #[CurrentUser] TokenUser $user, ?string $id = null): Response
    {
        return $this->respond(function () use ($request, $user, $id) {
            $input = PageInput::fromArray($request->toArray(), $id === null, true);
            $type = $input->publish ? PageEventType::Published : ($id === null ? PageEventType::DraftSaved : PageEventType::Unpublished);

            return ($this->change)(new ChangePage($id, $input->version, $type, $user->subject, $input->content));
        }, $id === null ? 201 : 200);
    }

    #[Route('/blog/admin/pages/{id}/{action}', requirements: ['action' => 'draft|publish|unpublish|review|approve|reject'], methods: ['PUT'])]
    public function transition(string $id, string $action, Request $request, #[CurrentUser] TokenUser $user): Response
    {
        return $this->respond(function () use ($id, $action, $request, $user) {
            $input = PageInput::fromArray($request->toArray(), false, $action === 'draft');
            $type = match ($action) {
                'draft' => PageEventType::DraftSaved,
                'review' => PageEventType::ReviewRequested,
                'approve' => PageEventType::ReviewApproved,
                'reject' => PageEventType::ReviewRejected,
                'publish' => PageEventType::Published,
                'unpublish' => PageEventType::Unpublished,
            };

            return ($this->change)(new ChangePage($id, $input->version, $type, $user->subject, $input->content));
        });
    }

    #[Route('/blog/admin/pages/{id}/history/{revision}', requirements: ['revision' => '\\d+'], methods: ['GET'])]
    public function revision(string $id, int $revision): Response
    {
        return $this->respond(fn () => $this->queries->revision($id, $revision) ?? throw new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException('Revision not found.'));
    }

    #[Route('/blog/admin/pages/{id}/history/{revision}/restore', requirements: ['revision' => '\\d+'], methods: ['POST'])]
    public function restore(string $id, int $revision, Request $request, #[CurrentUser] TokenUser $user): Response
    {
        return $this->respond(fn () => ($this->change)(new ChangePage(
            $id, PageInput::fromArray($request->toArray(), false, false)->version, PageEventType::DraftRestored, $user->subject, source: $revision,
        )));
    }

    #[Route('/blog/admin/pages/{id}', methods: ['DELETE'])]
    public function delete(string $id, Request $request, #[CurrentUser] TokenUser $user): Response
    {
        return $this->respond(fn () => ($this->change)(new ChangePage(
            $id, $request->query->getInt('version'), PageEventType::Archived, $user->subject,
        )), 204);
    }

    #[Route('/blog/admin/footer', methods: ['GET'])]
    public function adminFooter(): Response
    {
        return $this->respond(fn () => $this->footer->footer());
    }

    #[Route('/blog/admin/footer', methods: ['PUT'])]
    public function updateFooter(Request $request): Response
    {
        return $this->respond(fn () => $this->footer->saveFooter($request->toArray()));
    }

    #[Route('/blog/admin/pages/{id}/schedule', methods: ['GET'])]
    public function scheduleStatus(string $id): Response
    {
        return $this->respond(fn () => ['schedule'=>$this->schedule->get($id)]);
    }

    #[Route('/blog/admin/pages/{id}/schedule', methods: ['PUT'])]
    public function schedulePublication(string $id, Request $request, #[CurrentUser] TokenUser $user): Response
    {
        return $this->respond(function () use ($id,$request,$user) {
            $data = $request->toArray();
            $version = PageInput::fromArray($data,false,false)->version;
            if (!is_string($data['publish_at'] ?? null)) throw new \InvalidArgumentException('Publication date required.');
            return $this->schedule->schedule($id,$version,$data['publish_at'],$user->subject);
        });
    }

    #[Route('/blog/admin/pages/{id}/schedule', methods: ['DELETE'])]
    public function cancelSchedule(string $id, Request $request): Response
    {
        return $this->respond(function () use ($id,$request) {
            $this->schedule->cancel($id,$request->query->getInt('version'));
            return [];
        },204);
    }

    private function cached(Request $request, array $data): JsonResponse
    {
        $response = new JsonResponse($data);
        $response->setPublic()->setMaxAge(30)->setEtag(hash('sha256', $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }

    private function respond(callable $operation, int $status = 200): Response
    {
        try {
            $result = $operation();

            return $status === 204 ? new Response(status: 204) : new JsonResponse($result, $status, ['Cache-Control' => 'no-store']);
        } catch (UniqueConstraintViolationException) {
            return new JsonResponse(['error' => 'Ce slug est déjà utilisé.'], 409);
        } catch (\DomainException $error) {
            return new JsonResponse(['error' => $error->getMessage()], 409);
        } catch (\InvalidArgumentException $error) {
            return new JsonResponse(['error' => $error->getMessage()], 400);
        }
    }
}
