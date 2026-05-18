<?php

namespace App\Twig;

use App\Service\PanierService;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

/**
 * Rend le nombre d'articles du panier disponible dans tous les templates Twig
 * via la variable globale : {{ panier_count }}
 */
class PanierExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private PanierService $panierService,
    ) {}

    public function getGlobals(): array
    {
        try {
            $count = $this->panierService->getNombreArticles();
        } catch (\Exception $e) {
            $count = 0;
        }

        return [
            'panier_count' => $count,
        ];
    }
}
