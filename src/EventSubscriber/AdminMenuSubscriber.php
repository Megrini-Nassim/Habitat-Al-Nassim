<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Ibexa\AdminUi\Menu\Event\ConfigureMenuEvent;
use Ibexa\AdminUi\Menu\MainMenuBuilder;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Ajoute « Réservations » dans le menu Contenu du back-office.
 */
final class AdminMenuSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [ConfigureMenuEvent::MAIN_MENU => ['onMainMenu', 0]];
    }

    public function onMainMenu(ConfigureMenuEvent $event): void
    {
        $contenu = $event->getMenu()->getChild(MainMenuBuilder::ITEM_CONTENT);
        if ($contenu === null) {
            return;
        }

        $contenu->addChild('app_reservations', [
            'label' => 'Réservations',
            'route' => 'app_admin_reservations',
            'extras' => [
                'icon' => 'date',
                'orderNumber' => 25,
                'routes' => [['route' => 'app_admin_reservation_statut']],
            ],
        ]);
    }
}
