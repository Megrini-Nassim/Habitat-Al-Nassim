<?php

namespace App\Controller;

use Ibexa\Core\MVC\Symfony\View\ContentView;
use Ibexa\Contracts\Core\Repository\LocationService;
use Ibexa\Contracts\Core\Repository\ContentService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class FolderController extends AbstractController
{
    private LocationService $locationService;
    private ContentService $contentService;

    public function __construct(
        LocationService $locationService,
        ContentService $contentService
    ) {
        $this->locationService = $locationService;
        $this->contentService = $contentService;
    }

    public function listAction(ContentView $view): ContentView
    {
        $location = $view->getLocation();
        
        $children = $this->locationService->loadLocationChildren($location);
        
        $view->addParameters([
            'children' => $children->locations,
        ]);

        return $view;
    }
}