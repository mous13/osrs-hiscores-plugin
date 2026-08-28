<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Service;

use Citadel\OsrsHiscoresPlugin\Entity\OsrsAccount;
use Citadel\OsrsHiscoresPlugin\Hiscores\GameModeDetector;
use Citadel\OsrsHiscoresPlugin\Hiscores\HiscoresClient;
use Citadel\OsrsHiscoresPlugin\Hiscores\RsnNormalizer;
use Citadel\OsrsHiscoresPlugin\Repository\OsrsAccountRepository;
use Citadel\OsrsHiscoresPlugin\Service\Exception\AccountAlreadyLinkedException;
use DateTimeImmutable;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Forumify\Core\Entity\User;

class OsrsAccountService
{
    public const REFRESH_COOLDOWN = 300;

    public function __construct(
        private readonly OsrsAccountRepository $accountRepository,
        private readonly HiscoresClient $hiscoresClient,
        private readonly GameModeDetector $gameModeDetector,
        private readonly AccountVerificationService $verificationService,
    ) {
    }

    public function link(User $user, string $rsn): OsrsAccount
    {
        $rsn = trim($rsn);
        $existing = $this->accountRepository->findByNormalizedUsername(RsnNormalizer::normalize($rsn));
        if ($existing !== null) {
            if ($existing->isVerified() || $existing->hasActiveChallenge()) {
                throw new AccountAlreadyLinkedException($rsn);
            }
            $this->unlink($existing);
        }

        $detection = $this->gameModeDetector->detect(RsnNormalizer::normalize($rsn));

        $account = new OsrsAccount();
        $account->setUser($user);
        $account->setUsername($rsn);
        $account->setGameMode($detection->gameMode);
        $account->setHiscores($detection->hiscores);
        $account->setFetchedAt(new DateTimeImmutable());
        $account->setMain($this->accountRepository->findMainByUser($user) === null);

        try {
            $this->accountRepository->save($account);
        } catch (UniqueConstraintViolationException) {
            throw new AccountAlreadyLinkedException($rsn);
        }

        $this->verificationService->issueChallenge($account);

        return $account;
    }

    public function unlink(OsrsAccount $account): void
    {
        $user = $account->getUser();
        $wasMain = $account->isMain();
        $this->accountRepository->remove($account);

        if (!$wasMain) {
            return;
        }

        $remaining = $this->accountRepository->findByUser($user);
        $next = $remaining[0] ?? null;
        if ($next === null) {
            return;
        }

        $next->setMain(true);
        $this->accountRepository->save($next);
    }

    public function setMain(OsrsAccount $account): void
    {
        $current = $this->accountRepository->findMainByUser($account->getUser());
        if ($current !== null && $current->getId() === $account->getId()) {
            return;
        }

        if ($current !== null) {
            $current->setMain(false);
            $this->accountRepository->save($current, false);
        }
        $account->setMain(true);
        $this->accountRepository->save($account);
    }

    public function refresh(OsrsAccount $account): void
    {
        $account->setHiscores($this->hiscoresClient->fetch($account->getNormalizedUsername(), $account->getGameMode()));
        $account->setFetchedAt(new DateTimeImmutable());
        $this->accountRepository->save($account);
    }

    public function canRefresh(OsrsAccount $account): bool
    {
        $fetchedAt = $account->getFetchedAt();
        return $fetchedAt === null || $fetchedAt->getTimestamp() + self::REFRESH_COOLDOWN <= time();
    }
}
