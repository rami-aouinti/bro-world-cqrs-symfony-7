<?php
declare(strict_types=1);

use App\Configuration\ConfigurationValidator;
use App\Configuration\Domain\{ConfigurationEvent, ConfigurationEventType, ShopConfiguration, ThemePalette};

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

$validator = new ConfigurationValidator();
$defaults = $validator->validate(json_decode(ConfigurationValidator::DEFAULTS, true, flags: JSON_THROW_ON_ERROR));
rejects(InvalidArgumentException::class, fn () => ThemePalette::fromArray(['primary' => 'red']));
rejects(InvalidArgumentException::class, fn () => $validator->validate(array_replace($defaults, ['theme' => 'unknown'])));
rejects(InvalidArgumentException::class, fn () => $validator->validate(array_replace($defaults, ['phone' => '123'])));
rejects(InvalidArgumentException::class, fn () => $validator->validate(array_replace($defaults, ['logo' => 'http://example.test/a.png'])));

$legacy = $defaults;
unset($legacy['storefrontTheme']);
check($validator->validate($legacy)['storefrontTheme'] === 'marketplace', 'Legacy theme fallback failed');
foreach (['marketplace', 'luxury', 'next'] as $theme) {
    check($validator->validate(array_replace($defaults, ['storefrontTheme' => $theme]))['storefrontTheme'] === $theme, 'Theme not preserved');
}
foreach (['unknown', null, [], 1] as $invalid) {
    rejects(InvalidArgumentException::class, fn () => $validator->validate(array_replace($defaults, ['storefrontTheme' => $invalid])));
}
$tokens = $defaults['storefrontTokens'];
$tokens['luxury']['radius'] = 7;
check($validator->validate(array_replace($defaults, ['storefrontTokens' => $tokens]))['storefrontTokens']['luxury']['radius'] === 7, 'Design tokens were not preserved');
foreach ([['radius' => 33], ['accent' => 'url(evil)'], ['density' => 'invalid'], ['typography' => 'invalid'], ['css' => 'arbitrary']] as $invalid) {
    rejects(InvalidArgumentException::class, fn () => $validator->validate(array_replace($defaults, ['storefrontTokens' => ['next' => $invalid]])));
}
$v3 = $validator->validate(array_replace($defaults, ['storefrontTokens' => ['next' => [
    'light' => ['accent' => '#112233'],
    'dark' => ['accent' => '#aabbcc', 'background' => '#101010'],
    'elevation' => 'material',
]]]))['storefrontTokens'];
check($v3['next']['light']['accent'] === '#112233', 'Light palette lost');
check($v3['next']['dark']['accent'] === '#aabbcc', 'Dark palette lost');
check($v3['next']['elevation'] === 'material', 'Material elevation lost');
check($v3['luxury'] === $defaults['storefrontTokens']['luxury'], 'Other theme changed');
foreach ([['light' => ['css' => '#ffffff']], ['dark' => ['surface' => 'url(evil)']], ['light' => null], ['elevation' => 'unknown']] as $invalid) {
    rejects(InvalidArgumentException::class, fn () => $validator->validate(array_replace($defaults, ['storefrontTokens' => ['next' => $invalid]])));
}
$live = new ShopConfiguration();
$import = new ConfigurationEvent(12, ConfigurationEventType::Imported, $defaults, 'migration', '2026-12-02 00:00:00');
$live->apply($import);
$edited = array_replace($defaults, ['shopTitle' => 'Bro World Plus', 'storefrontTheme' => 'luxury']);
$draft = $live->change(12, ConfigurationEventType::DraftSaved, $edited, 'admin');
check($live->latest() === $draft && $live->published() === $import, 'Draft leaked into public state');
rejects(DomainException::class, fn () => $live->change(12, ConfigurationEventType::Published, $edited, 'other-admin'));
$published = $live->change(13, ConfigurationEventType::Published, $edited, 'admin');
check($live->published() === $published, 'Publication did not update public state');
$restored = $live->change(14, ConfigurationEventType::Restored, $defaults, 'admin', 12);
check($restored->sourceVersion === 12 && $restored->version === 15, 'Restoration must create a new revision');

$replayed = new ShopConfiguration();
foreach ([$import, $draft, $published, $restored] as $event) {
    $replayed->apply($event);
}
check($replayed->published() === $restored && $replayed->latest() === $live->latest(), 'Replay differs from live state');
echo "Configuration domain checks passed.\n";
