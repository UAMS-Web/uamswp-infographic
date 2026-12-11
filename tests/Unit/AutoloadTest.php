<?php

/**
 * includes/autoload.php: the class-to-file mapping and its registration.
 *
 * @see includes/autoload.php
 */

declare(strict_types=1);
use UAMSWeb\Infographic\Model\Tile;
use UAMSWeb\Infographic\Renderer;

// PHP reports __DIR__ with the platform's separator (a backslash on Windows); the
// mapping itself always appends forward slashes, and that part is compared exactly.
it('maps a plugin class to its file under includes/', function (string $class, string $file): void {
    expect(uamswp_infographic_class_file($class))
        ->toBe(dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'includes/'.$file);
})->with([
    'top level' => [Renderer::class, 'Renderer.php'],
    'a sub-namespace' => [Tile::class, 'Model/Tile.php'],
]);

it('maps no class outside the plugin namespace', function (string $class): void {
    expect(uamswp_infographic_class_file($class))->toBeNull();
})->with([
    'another vendor' => ['Other\Renderer'],
    'the namespace later in the name' => ['Other\UAMSWeb\Infographic\Renderer'],
    'a name ending in the namespace' => ['Other\UAMSWeb\Infographic\\'],
    'the template namespace' => ['UAMSWeb\PluginTemplate\Plugin'],
]);

it('registers an autoloader, defined in includes/autoload.php, that loads nothing outside the plugin', function (): void {
    $loaders = array_values(array_filter(
        spl_autoload_functions(),
        static fn (callable $loader): bool => $loader instanceof Closure
            && (new ReflectionFunction($loader))->getFileName()
                === dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'includes'.DIRECTORY_SEPARATOR.'autoload.php'
    ));

    expect($loaders)->toHaveCount(1);

    // Calling it covers its lines, so mutation testing runs this test against them.
    $before = get_included_files();
    $loaders[0]('Other\\NotAClass');

    expect(get_included_files())->toBe($before);
});
