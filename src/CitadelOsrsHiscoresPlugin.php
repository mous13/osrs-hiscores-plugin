<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin;

use Forumify\Plugin\AbstractForumifyPlugin;
use Forumify\Plugin\PluginMetadata;

/** @codeCoverageIgnore */
class CitadelOsrsHiscoresPlugin extends AbstractForumifyPlugin
{
    public function getPluginMetadata(): PluginMetadata
    {
        return new PluginMetadata(
            'OSRS Hiscores',
            'Citadel',
            'Link Old School RuneScape accounts to forum profiles and display their hiscores.',
            null,
            'osrs_admin_account_list',
        );
    }

    public function getPermissions(): array
    {
        return [
            'admin' => [
                'accounts' => [
                    'view',
                    'manage',
                ],
            ],
        ];
    }
}
