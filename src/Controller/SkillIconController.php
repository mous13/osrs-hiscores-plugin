<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Controller;

use Citadel\OsrsHiscoresPlugin\Service\SkillIconLocator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\EventListener\AbstractSessionListener;
use Symfony\Component\Routing\Attribute\Route;

class SkillIconController extends AbstractController
{
    public function __construct(private readonly SkillIconLocator $skillIconLocator)
    {
    }

    #[Route('/skill-icon/{skill}', 'skill_icon', requirements: ['skill' => '[a-z]+'])]
    public function __invoke(string $skill): Response
    {
        $path = $this->skillIconLocator->getPath($skill);
        if ($path === null) {
            throw $this->createNotFoundException("No icon for skill \"$skill\".");
        }

        $response = new BinaryFileResponse($path);
        $response->headers->set('Content-Type', 'image/png');
        $response->headers->set(AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER, 'true');
        $response->setPublic();
        $response->setMaxAge(31536000);
        $response->setImmutable();

        return $response;
    }
}
