<?php

declare(strict_types=1);

$finder = (new PhpCsFixer\Finder())
    ->in(['public', 'config', 'src', 'templates', 'tests']);

return (new PhpCsFixer\Config())
    ->setRules([
        '@PSR12' => true,
        'strict_param' => true,
        'declare_strict_types' => true,
    ])
    ->setFinder($finder);
