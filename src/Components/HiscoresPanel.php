<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Components;

use Citadel\OsrsHiscoresPlugin\Repository\OsrsAccountRepository;
use Forumify\Core\Entity\User;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\ExposeInTemplate;

#[AsTwigComponent('Osrs\\HiscoresPanel', '@CitadelOsrsHiscoresPlugin/frontend/components/hiscores_panel.html.twig')]
class HiscoresPanel
{
    public User $user;

    public function __construct(private readonly OsrsAccountRepository $accountRepository)
    {
    }

    #[ExposeInTemplate]
    public function getAccounts(): array
    {
        return $this->accountRepository->findByUser($this->user);
    }
}
