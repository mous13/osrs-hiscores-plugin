<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Controller;

use Citadel\OsrsHiscoresPlugin\Entity\OsrsAccount;
use Citadel\OsrsHiscoresPlugin\Form\LinkAccountType;
use Citadel\OsrsHiscoresPlugin\Hiscores\Exception\HiscoresUnavailableException;
use Citadel\OsrsHiscoresPlugin\Hiscores\Exception\PlayerNotFoundException;
use Citadel\OsrsHiscoresPlugin\Repository\OsrsAccountRepository;
use Citadel\OsrsHiscoresPlugin\Service\AccountVerificationService;
use Citadel\OsrsHiscoresPlugin\Service\Exception\AccountAlreadyLinkedException;
use Citadel\OsrsHiscoresPlugin\Service\OsrsAccountService;
use Forumify\Core\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[IsGranted('ROLE_USER')]
class AccountController extends AbstractController
{
    public function __construct(
        private readonly OsrsAccountRepository $accountRepository,
        private readonly OsrsAccountService $accountService,
        private readonly AccountVerificationService $verificationService,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('/accounts', 'accounts')]
    public function accounts(Request $request): Response
    {
        $user = $this->getAuthenticatedUser();
        $form = $this->createForm(LinkAccountType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $response = $this->handleLink($form, $user);
            if ($response !== null) {
                return $response;
            }
        }

        return $this->render('@CitadelOsrsHiscoresPlugin/frontend/account/accounts.html.twig', [
            'form' => $form->createView(),
            'accounts' => $this->accountRepository->findByUser($user),
        ]);
    }

    #[Route('/accounts/{id}/verify', 'accounts_verify', methods: 'POST')]
    public function verify(Request $request, OsrsAccount $account): Response
    {
        $this->assertOwner($account);
        $this->assertCsrf($request, 'verify', $account);

        if ($account->isVerified() || !$account->hasActiveChallenge()) {
            $this->addFlash('error', 'osrs.accounts.challenge.expired');
            return $this->redirectToRoute('osrs_accounts');
        }

        try {
            if ($this->verificationService->verify($account)) {
                $this->addFlash('success', 'osrs.accounts.challenge.verified');
            } else {
                $this->addFlash('error', $this->translator->trans('osrs.accounts.challenge.no_gain', [
                    'skill' => $account->getChallengeSkill(),
                ]));
            }
        } catch (PlayerNotFoundException) {
            $this->addFlash('error', 'osrs.accounts.not_found');
        } catch (HiscoresUnavailableException) {
            $this->addFlash('error', 'osrs.accounts.unavailable');
        }

        return $this->redirectToRoute('osrs_accounts');
    }

    #[Route('/accounts/{id}/challenge', 'accounts_challenge', methods: 'POST')]
    public function newChallenge(Request $request, OsrsAccount $account): Response
    {
        $this->assertOwner($account);
        $this->assertCsrf($request, 'challenge', $account);

        if ($account->isVerified() || $account->hasActiveChallenge()) {
            return $this->redirectToRoute('osrs_accounts');
        }

        if ($this->verificationService->issueChallenge($account)) {
            $this->addFlash('success', $this->translator->trans('osrs.accounts.challenge.issued', [
                'skill' => $account->getChallengeSkill(),
            ]));
        } else {
            $this->addFlash('error', 'osrs.accounts.challenge.none_available');
        }

        return $this->redirectToRoute('osrs_accounts');
    }

    #[Route('/accounts/{id}/main', 'accounts_main', methods: 'POST')]
    public function setMain(Request $request, OsrsAccount $account): Response
    {
        $this->assertOwner($account);
        $this->assertCsrf($request, 'main', $account);

        $this->accountService->setMain($account);
        $this->addFlash('success', 'osrs.accounts.main_set');

        return $this->redirectToRoute('osrs_accounts');
    }

    #[Route('/accounts/{id}/unlink', 'accounts_unlink', methods: 'POST')]
    public function unlink(Request $request, OsrsAccount $account): Response
    {
        $this->assertOwner($account);
        $this->assertCsrf($request, 'unlink', $account);

        $this->accountService->unlink($account);
        $this->addFlash('success', 'osrs.accounts.unlinked');

        return $this->redirectToRoute('osrs_accounts');
    }

    #[Route('/accounts/{id}/refresh', 'accounts_refresh', methods: 'POST')]
    public function refresh(Request $request, OsrsAccount $account): Response
    {
        $this->assertOwner($account);
        $this->assertCsrf($request, 'refresh', $account);

        if (!$this->accountService->canRefresh($account)) {
            $this->addFlash('error', 'osrs.accounts.refresh_cooldown');
            return $this->redirectToRoute('osrs_accounts');
        }

        try {
            $this->accountService->refresh($account);
            $this->addFlash('success', 'osrs.accounts.refreshed');
        } catch (PlayerNotFoundException) {
            $this->addFlash('error', 'osrs.accounts.not_found');
        } catch (HiscoresUnavailableException) {
            $this->addFlash('error', 'osrs.accounts.unavailable');
        }

        return $this->redirectToRoute('osrs_accounts');
    }

    private function handleLink(FormInterface $form, User $user): ?Response
    {
        $data = $form->getData();

        try {
            $this->accountService->link($user, $data['username'], $data['gameMode']);
        } catch (AccountAlreadyLinkedException) {
            $form->get('username')->addError(new FormError($this->translator->trans('osrs.accounts.already_linked')));
            return null;
        } catch (PlayerNotFoundException) {
            $form->get('username')->addError(new FormError($this->translator->trans('osrs.accounts.not_found')));
            return null;
        } catch (HiscoresUnavailableException) {
            $this->addFlash('error', 'osrs.accounts.unavailable');
            return null;
        }

        $this->addFlash('success', 'osrs.accounts.linked');
        return $this->redirectToRoute('osrs_accounts');
    }

    private function getAuthenticatedUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        return $user;
    }

    private function assertOwner(OsrsAccount $account): void
    {
        if ($account->getUser()->getId() !== $this->getAuthenticatedUser()->getId()) {
            throw $this->createAccessDeniedException();
        }
    }

    private function assertCsrf(Request $request, string $action, OsrsAccount $account): void
    {
        $token = $request->request->getString('_token');
        if (!$this->isCsrfTokenValid("osrs-account-$action-{$account->getId()}", $token)) {
            throw $this->createAccessDeniedException();
        }
    }
}
