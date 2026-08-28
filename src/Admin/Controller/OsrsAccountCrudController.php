<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Admin\Controller;

use Citadel\OsrsHiscoresPlugin\Entity\OsrsAccount;
use Forumify\Admin\Crud\AbstractCrudController;
use LogicException;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * @extends AbstractCrudController<OsrsAccount>
 */
#[Route('/accounts', 'account')]
#[IsGranted('osrs-hiscores.admin.accounts.view')]
class OsrsAccountCrudController extends AbstractCrudController
{
    protected bool $allowCreate = false;
    protected bool $allowEdit = false;
    protected ?string $permissionView = 'osrs-hiscores.admin.accounts.view';
    protected ?string $permissionDelete = 'osrs-hiscores.admin.accounts.manage';

    protected function getTranslationPrefix(): string
    {
        return 'osrs.' . parent::getTranslationPrefix();
    }

    protected function getEntityClass(): string
    {
        return OsrsAccount::class;
    }

    protected function getTableName(): string
    {
        return 'Osrs\\AccountTable';
    }

    protected function getForm(?object $data): FormInterface
    {
        throw new LogicException('OSRS accounts cannot be created or edited.');
    }

    #[Route('/{id}/verify', '_verify', methods: 'POST')]
    #[IsGranted('osrs-hiscores.admin.accounts.manage')]
    public function verify(Request $request, OsrsAccount $account): Response
    {
        $token = $request->request->getString('_token');
        if (!$this->isCsrfTokenValid("osrs-admin-verify-{$account->getId()}", $token)) {
            throw $this->createAccessDeniedException();
        }

        if (!$account->isVerified()) {
            $account->setVerified(true);
            $account->setChallengeSkill(null);
            $account->setChallengeXp(null);
            $account->setChallengeExpiresAt(null);
            $this->repository->save($account);
            $this->addFlash('success', 'osrs.admin.verified');
        }

        return $this->redirectToRoute('osrs_admin_account_list');
    }
}
