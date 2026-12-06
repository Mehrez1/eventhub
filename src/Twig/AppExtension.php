<?php

namespace App\Twig;

use Symfony\Component\Routing\Exception\ExceptionInterface;
use Symfony\Component\Routing\RouterInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function __construct(private RouterInterface $router)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('has_path', [$this, 'hasPath']),
        ];
    }

    public function hasPath(string $path): bool
    {
        try {
            $this->router->match($path);

            return true;
        } catch (ExceptionInterface) {
            return false;
        }
    }
}
