<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Service;

use Citadel\OsrsHiscoresPlugin\Entity\OsrsAccount;
use Citadel\OsrsHiscoresPlugin\Hiscores\HiscoresClient;
use Citadel\OsrsHiscoresPlugin\Repository\OsrsAccountRepository;
use DateTimeImmutable;

class AccountVerificationService
{
    public const CHALLENGE_WINDOW = '+48 hours';
    private const MAX_SKILL_XP = 200000000;

    public function __construct(
        private readonly OsrsAccountRepository $accountRepository,
        private readonly HiscoresClient $hiscoresClient,
    ) {
    }

    public function issueChallenge(OsrsAccount $account): bool
    {
        $skill = $this->pickChallengeSkill($account);
        if ($skill === null) {
            $this->clearChallenge($account);
            $this->accountRepository->save($account);
            return false;
        }

        $account->setChallengeSkill($skill['name']);
        $account->setChallengeXp((int)$skill['xp']);
        $account->setChallengeExpiresAt(new DateTimeImmutable(self::CHALLENGE_WINDOW));
        $this->accountRepository->save($account);

        return true;
    }

    public function verify(OsrsAccount $account): bool
    {
        $hiscores = $this->hiscoresClient->fetch($account->getNormalizedUsername(), $account->getGameMode());
        $account->setHiscores($hiscores);
        $account->setFetchedAt(new DateTimeImmutable());

        $xp = $this->findSkillXp($hiscores, (string)$account->getChallengeSkill());
        if ($xp !== null && $xp > (int)$account->getChallengeXp()) {
            $account->setVerified(true);
            $this->clearChallenge($account);
            $this->accountRepository->save($account);
            return true;
        }

        $this->accountRepository->save($account);
        return false;
    }

    private function pickChallengeSkill(OsrsAccount $account): ?array
    {
        $eligible = array_values(array_filter(
            $account->getSkills(),
            static fn (array $skill) => ($skill['id'] ?? 0) !== 0
                && isset($skill['name'])
                && ($skill['xp'] ?? 0) < self::MAX_SKILL_XP,
        ));

        return $eligible === [] ? null : $eligible[array_rand($eligible)];
    }

    private function findSkillXp(array $hiscores, string $skillName): ?int
    {
        foreach ($hiscores['skills'] ?? [] as $skill) {
            if (($skill['name'] ?? null) === $skillName) {
                return (int)($skill['xp'] ?? 0);
            }
        }
        return null;
    }

    private function clearChallenge(OsrsAccount $account): void
    {
        $account->setChallengeSkill(null);
        $account->setChallengeXp(null);
        $account->setChallengeExpiresAt(null);
    }
}
