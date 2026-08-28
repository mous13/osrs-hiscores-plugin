<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Admin\MenuBuilder;

use Forumify\Admin\MenuBuilder\AdminMenuBuilderInterface;
use Forumify\Core\MenuBuilder\Menu;
use Forumify\Core\MenuBuilder\MenuItem;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class AdminMenuBuilder implements AdminMenuBuilderInterface
{
    public function __construct(private readonly UrlGeneratorInterface $urlGenerator)
    {
    }

    public function build(Menu $menu): void
    {
        $menu->addItem(new Menu('OSRS Hiscores', ['icon' => 'ph ph-sword', 'permission' => 'osrs-hiscores.admin.accounts.view'], [
            new MenuItem('Accounts', $this->urlGenerator->generate('osrs_admin_account_list'), [
                'icon' => 'ph ph-users',
                'permission' => 'osrs-hiscores.admin.accounts.view',
            ]),
        ]));
    }
}
