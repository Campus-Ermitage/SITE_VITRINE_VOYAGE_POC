<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Ajoute le filtre nl2br (équivalent de nl2br(htmlspecialchars(...)) utilisé dans l'ancien projet).
 */
class AppExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('nl2br', [$this, 'nl2br'], ['is_safe' => ['html']]),
        ];
    }

    public function nl2br(?string $value): string
    {
        return nl2br(htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'));
    }
}
