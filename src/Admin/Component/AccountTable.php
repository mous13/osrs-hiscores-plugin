<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Admin\Component;

use Citadel\OsrsHiscoresPlugin\Entity\GameMode;
use Citadel\OsrsHiscoresPlugin\Entity\OsrsAccount;
use DateTimeImmutable;
use Forumify\Core\Component\Table\AbstractDoctrineTable;
use Forumify\Core\Entity\User;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent('Osrs\\AccountTable', '@Forumify/components/table/table.html.twig')]
#[IsGranted('osrs-hiscores.admin.accounts.view')]
class AccountTable extends AbstractDoctrineTable
{
    protected function getEntityClass(): string
    {
        return OsrsAccount::class;
    }

    protected function buildTable(): void
    {
        $this
            ->addColumn('user', [
                'field' => 'user',
                'renderer' => static fn (User $user) => htmlspecialchars($user->getUsername()),
                'searchable' => false,
                'sortable' => false,
            ])
            ->addColumn('username', [
                'field' => 'username',
                'sortable' => true,
            ])
            ->addColumn('gameMode', [
                'field' => 'gameMode',
                'renderer' => static fn (GameMode $gameMode) => $gameMode->name,
                'searchable' => false,
                'sortable' => true,
            ])
            ->addColumn('main', [
                'field' => 'main',
                'renderer' => static fn (bool $main) => $main ? '<i class="ph ph-check"></i>' : '',
                'searchable' => false,
                'sortable' => false,
            ])
            ->addColumn('fetchedAt', [
                'field' => 'fetchedAt',
                'renderer' => static fn (?DateTimeImmutable $fetchedAt) => $fetchedAt?->format('Y-m-d H:i') ?? '',
                'searchable' => false,
                'sortable' => true,
            ])
            ->addColumn('actions', [
                'field' => 'id',
                'label' => '',
                'renderer' => $this->renderActionColumn(...),
                'searchable' => false,
                'sortable' => false,
            ]);
    }

    private function renderActionColumn(int $id): string
    {
        if (!$this->security->isGranted('osrs-hiscores.admin.accounts.manage')) {
            return '';
        }
        return $this->renderAction('osrs_admin_account_delete', ['identifier' => $id], 'x');
    }
}
