<?php
declare(strict_types=1);

use App\Blog\Domain\{EditorialPage, PageContent, PageEvent, PageEventType};

spl_autoload_register(static function (string $class): void {
    require __DIR__.'/../src/'.str_replace('\\', '/', $class).'.php';
});

function check(bool $valid, string $message): void
{
    if (!$valid) {
        throw new RuntimeException($message);
    }
}

function rejects(string $exception, callable $action): void
{
    try {
        $action();
    } catch (Throwable $error) {
        if ($error instanceof $exception) {
            return;
        }
        throw $error;
    }
    throw new RuntimeException('Expected '.$exception);
}

$base = ['slug' => 'contact', 'category' => 'service', 'title' => 'Contact', 'description' => 'Révision publique', 'position' => 3];
$content = PageContent::fromArray($base);
$draftContent = PageContent::fromArray(array_replace($base, ['description' => 'Brouillon privé']));
$editor = new EditorialPage();
$events[] = new PageEvent(7, PageEventType::Published, $content, 'migration', '2026-12-02 00:00:00');
$editor->apply($events[0]);
$events[] = $editor->change(7, PageEventType::DraftSaved, 'admin', $draftContent);
check($editor->live?->content === $content && $editor->latest?->content === $draftContent, 'Draft leaked into public state');
rejects(DomainException::class, fn () => $editor->change(7, PageEventType::Published, 'stale-admin'));
rejects(DomainException::class, fn () => $editor->change(8, PageEventType::DraftSaved, 'admin',
    PageContent::fromArray(array_replace($base, ['slug' => 'changed']))));
rejects(InvalidArgumentException::class, fn () => $editor->change(8, PageEventType::Published, 'admin',
    PageContent::fromArray(array_replace($base, ['description' => '  ']))));
$events[] = $editor->change(8, PageEventType::Published, 'admin');
check($editor->live?->content === $draftContent, 'Published revision did not replace public state');
$events[] = $editor->change(9, PageEventType::Unpublished, 'admin');
check($editor->live === null && $editor->publicSlug === 'contact', 'Unpublishing lost slug ownership');
$events[] = $editor->change(10, PageEventType::Archived, 'admin');
rejects(DomainException::class, fn () => $editor->change(11, PageEventType::Published, 'admin'));
$events[] = $editor->change(11, PageEventType::DraftRestored, 'admin', $content, 7);
check(!$editor->archived && $editor->live === null && $editor->latest->restoredFrom === 7, 'Restoration must create a private draft');
$events[] = $editor->change(12, PageEventType::Published, 'admin');

$replayed = new EditorialPage();
foreach ($events as $event) {
    $replayed->apply($event);
}
check($replayed->live === $editor->live && $replayed->latest === $editor->latest, 'Replay differs from live state');
rejects(InvalidArgumentException::class, fn () => PageContent::fromArray(array_replace($base, ['position' => -1])));
rejects(InvalidArgumentException::class, fn () => PageContent::fromArray(array_replace($base, ['category' => 'invalid'])));
$workflow = new EditorialPage();
$workflow->change(0, PageEventType::DraftSaved, 'editor', $content);
$workflow->change(1, PageEventType::ReviewRequested, 'editor');
rejects(DomainException::class, fn () => $workflow->change(2, PageEventType::Published, 'admin'));
$workflow->change(2, PageEventType::ReviewRejected, 'reviewer');
rejects(DomainException::class, fn () => $workflow->change(3, PageEventType::Published, 'admin'));
$workflow->change(3, PageEventType::ReviewRequested, 'editor');
$workflow->change(4, PageEventType::ReviewApproved, 'reviewer');
$workflow->change(5, PageEventType::Published, 'admin');
check($workflow->live?->content === $content, 'Approved content was not published');
$seo = PageContent::fromArray(array_replace($base, ['seo_title'=>'SEO title','seo_description'=>'Summary','seo_noindex'=>true]));
check($seo->toArray()['seo_noindex'] === true, 'SEO flag lost');
check(PageContent::fromArray($seo->toArray())->seo_title === 'SEO title', 'SEO round trip failed');
rejects(InvalidArgumentException::class, fn () => PageContent::fromArray(array_replace($base, ['seo_noindex'=>'false'])));
echo "Blog editorial page checks passed.\n";
