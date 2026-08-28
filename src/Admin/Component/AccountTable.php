<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Admin\Component;

use Citadel\OsrsHiscoresPlugin\Entity\GameMode;
use Citadel\OsrsHiscoresPlugin\Entity\OsrsAccount;
use DateTimeImmutable;
use Forumify\Core\Component\Table\AbstractDoctrineTable;
use Forumify\Core\Entity\User;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent('Osrs\\AccountTable', '@Forumify/components/table/table.html.twig')]
#[IsGranted('osrs-hiscores.admin.accounts.view')]
class AccountTable extends AbstractDoctrineTable
{
    public function __construct(
        private readonly TranslatorInterface $translator,
        private readonly UrlGeneratorInterface $router,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }

    protected function getEntityClass(): string
    {
        return OsrsAccount::class;
    }

    protected function buildTable(): void
    {
        $this
            ->addColumn('user', [
                'field' => 'user',
                'label' => 'Forum user',
                'renderer' => static fn (User $user) => htmlspecialchars($user->getUsername()),
                'searchable' => false,
                'sortable' => false,
            ])
            ->addColumn('username', [
                'field' => 'username',
                'label' => 'osrs.admin.table.username',
                'renderer' => static fn (string $username) => htmlspecialchars($username),
                'sortable' => true,
            ])
            ->addColumn('gameMode', [
                'field' => 'gameMode',
                'label' => 'osrs.admin.table.game_mode',
                'renderer' => fn (GameMode $gameMode) => htmlspecialchars($this->translator->trans($gameMode->getTranslationKey())),
                'searchable' => false,
                'sortable' => true,
            ])
            ->addColumn('main', [
                'field' => 'main',
                'renderer' => static fn (bool $main) => $main ? '<i class="ph ph-check"></i>' : '',
                'searchable' => false,
                'sortable' => false,
            ])
            ->addColumn('verified', [
                'field' => 'verified',
                'label' => 'osrs.admin.table.verified',
                'renderer' => static fn (bool $verified) => $verified ? '<i class="ph ph-seal-check"></i>' : '',
                'searchable' => false,
                'sortable' => true,
            ])
            ->addColumn('fetchedAt', [
                'field' => 'fetchedAt',
                'label' => 'osrs.admin.table.fetched_at',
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

    private function renderActionColumn(int $id, OsrsAccount $account): string
    {
        if (!$this->security->isGranted('osrs-hiscores.admin.accounts.manage')) {
            return '';
        }

        $actions = '';
        if (!$account->isVerified()) {
            $actions .= $this->renderVerifyAction($id);
        }
        $actions .= $this->renderAction('osrs_admin_account_delete', ['identifier' => $id], 'x');

        return "<div class='flex items-center gap-1'>$actions</div>";
    }

    private function renderVerifyAction(int $id): string
    {
        $url = $this->router->generate('osrs_admin_account_verify', ['id' => $id]);
        $token = htmlspecialchars($this->csrfTokenManager->getToken("osrs-admin-verify-$id")->getValue());

        return "<form method='post' action='$url'>"
            . "<input type='hidden' name='_token' value='$token'>"
            . "<button type='submit' class='btn-link btn-icon btn-small'><i class='ph ph-seal-check'></i></button>"
            . '</form>';
    }
}
