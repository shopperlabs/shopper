<?php

declare(strict_types=1);

/*
 * Translation parity guard for every shipped locale.
 *
 * Locales and packages are discovered from the filesystem, so a new
 * language is covered automatically as soon as its first lang directory
 * lands. English is the reference: every other locale must ship the
 * same files, the same keys in the same order, the same placeholders
 * and the same number of pluralization segments, plus a translated
 * country list, and must be registered in the default admin locales
 * config so it actually appears in the locale switcher.
 */

function i18nPackages(): array
{
    $packages = [];

    foreach (glob(dirname(__DIR__, 2).'/packages/*/resources/lang/en', GLOB_ONLYDIR) as $enDir) {
        $packages[basename(dirname(dirname(dirname($enDir))))] = dirname($enDir);
    }

    ksort($packages);

    return $packages;
}

function i18nLocales(): array
{
    $locales = [];

    foreach (i18nPackages() as $langDir) {
        foreach (scandir($langDir) as $entry) {
            if ($entry[0] !== '.' && $entry !== 'countries' && is_dir($langDir.'/'.$entry)) {
                $locales[$entry] = true;
            }
        }
    }

    unset($locales['en']);
    $locales = array_keys($locales);
    sort($locales);

    return $locales;
}

function i18nFiles(string $dir): array
{
    if (! is_dir($dir)) {
        return [];
    }

    $files = [];
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));

    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'php') {
            $files[] = mb_substr($file->getPathname(), mb_strlen($dir) + 1);
        }
    }

    sort($files);

    return $files;
}

function i18nFlatten(array $translations, string $prefix = ''): array
{
    $flat = [];

    foreach ($translations as $key => $value) {
        $flatKey = $prefix === '' ? (string) $key : $prefix.'.'.$key;

        if (is_array($value)) {
            $flat += i18nFlatten($value, $flatKey);
        } else {
            $flat[$flatKey] = $value;
        }
    }

    return $flat;
}

function i18nPlaceholders(string $value): array
{
    // A placeholder directly attached to a word is not a placeholder:
    // Swedish writes the definite article as a suffix, e.g. "URL:en".
    preg_match_all('/(?<![a-zA-Z0-9]):[a-zA-Z_]+/', $value, $matches);

    $placeholders = $matches[0];
    sort($placeholders);

    return $placeholders;
}

it('ships the same translation files as english for every locale', function (string $locale): void {
    $violations = [];

    foreach (i18nPackages() as $package => $langDir) {
        $english = i18nFiles($langDir.'/en');
        $translated = i18nFiles($langDir.'/'.$locale);

        foreach (array_diff($english, $translated) as $file) {
            $violations[] = $package.'/'.$locale.' is missing '.$file;
        }

        foreach (array_diff($translated, $english) as $file) {
            $violations[] = $package.'/'.$locale.' has extra file '.$file.' with no english source';
        }
    }

    expect($violations)->toBeEmpty(implode(PHP_EOL, $violations));
})->with(fn (): array => array_combine(i18nLocales(), i18nLocales()));

it('keeps key, placeholder and plural parity with english for every locale', function (string $locale): void {
    $violations = [];

    foreach (i18nPackages() as $package => $langDir) {
        foreach (i18nFiles($langDir.'/en') as $file) {
            $translatedFile = $langDir.'/'.$locale.'/'.$file;

            if (! file_exists($translatedFile)) {
                continue; // Reported by the file parity test above.
            }

            $english = i18nFlatten(require $langDir.'/en/'.$file);
            $translated = i18nFlatten(require $translatedFile);

            if (array_keys($english) !== array_keys($translated)) {
                $missing = array_diff(array_keys($english), array_keys($translated));
                $extra = array_diff(array_keys($translated), array_keys($english));

                $violations[] = $package.'/'.$locale.'/'.$file
                    .($missing ? ' missing keys: '.implode(', ', $missing) : '')
                    .($extra ? ' extra keys: '.implode(', ', $extra) : '')
                    .(! $missing && ! $extra ? ' keys out of order' : '');

                continue;
            }

            foreach ($english as $key => $value) {
                if (i18nPlaceholders((string) $value) !== i18nPlaceholders((string) $translated[$key])) {
                    $violations[] = $package.'/'.$locale.'/'.$file.' '.$key.' placeholder mismatch';
                }

                if (mb_substr_count((string) $value, '|') !== mb_substr_count((string) $translated[$key], '|')) {
                    $violations[] = $package.'/'.$locale.'/'.$file.' '.$key.' plural segment mismatch';
                }
            }
        }
    }

    expect($violations)->toBeEmpty(implode(PHP_EOL, $violations));
})->with(fn (): array => array_combine(i18nLocales(), i18nLocales()));

it('ships a translated country list for every locale', function (string $locale): void {
    $countriesDir = dirname(__DIR__, 2).'/packages/core/resources/lang/countries';
    $english = json_decode(file_get_contents($countriesDir.'/en.json'), true);
    $file = $countriesDir.'/'.$locale.'.json';

    expect(file_exists($file))->toBeTrue('Missing countries/'.$locale.'.json');

    $translated = json_decode(file_get_contents($file), true);

    // Country lists are looked up by code, so key order may follow the
    // translated names (fr.json does); the key set must match exactly.
    $englishKeys = array_keys($english);
    $translatedKeys = array_keys($translated);
    sort($englishKeys);
    sort($translatedKeys);

    expect($translatedKeys)->toBe($englishKeys);
})->with(fn (): array => array_combine(i18nLocales(), i18nLocales()));

it('registers every shipped locale in the default admin locales config', function (): void {
    $root = dirname(__DIR__, 2);
    $config = file_get_contents($root.'/packages/admin/config/admin.php');

    preg_match("/'locales' => \[(.*?)\n    \]/s", $config, $block);
    preg_match_all("/'([a-z]{2})' => \['label' => '[^']+', 'flag' => '([a-z]{2})'\]/", $block[1] ?? '', $matches, PREG_SET_ORDER);

    $registered = [];

    foreach ($matches as $match) {
        $registered[$match[1]] = $match[2];
    }

    foreach (['en', ...i18nLocales()] as $locale) {
        expect($registered)->toHaveKey($locale, message: 'Locale '.$locale.' is shipped but not registered in config locales')
            ->and(file_exists($root.'/packages/admin/public/images/flags/'.$registered[$locale].'.svg'))
            ->toBeTrue('Missing flag for locale '.$locale);
    }
});
