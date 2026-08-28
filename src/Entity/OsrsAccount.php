<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Entity;

use Citadel\OsrsHiscoresPlugin\Hiscores\CombatLevelCalculator;
use Citadel\OsrsHiscoresPlugin\Hiscores\RsnNormalizer;
use Citadel\OsrsHiscoresPlugin\Repository\OsrsAccountRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use Forumify\Core\Entity\IdentifiableEntityTrait;
use Forumify\Core\Entity\TimestampableEntityTrait;
use Forumify\Core\Entity\User;

#[ORM\Entity(repositoryClass: OsrsAccountRepository::class)]
#[ORM\Table(name: 'osrs_account')]
class OsrsAccount
{
    use IdentifiableEntityTrait;
    use TimestampableEntityTrait;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(length: 12)]
    private string $username;

    #[ORM\Column(length: 12, unique: true)]
    private string $normalizedUsername;

    #[ORM\Column(length: 32, enumType: GameMode::class)]
    private GameMode $gameMode = GameMode::Main;

    #[ORM\Column]
    private bool $main = false;

    #[ORM\Column(nullable: true)]
    private ?array $hiscores = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $fetchedAt = null;

    #[ORM\Column]
    private bool $verified = false;

    #[ORM\Column(length: 32, nullable: true)]
    private ?string $challengeSkill = null;

    #[ORM\Column(nullable: true, options: ['unsigned' => true])]
    private ?int $challengeXp = null;

    #[ORM\Column(nullable: true)]
    private ?DateTimeImmutable $challengeExpiresAt = null;

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): void
    {
        $this->user = $user;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function setUsername(string $username): void
    {
        $this->username = $username;
        $this->normalizedUsername = RsnNormalizer::normalize($username);
    }

    public function getNormalizedUsername(): string
    {
        return $this->normalizedUsername;
    }

    public function getGameMode(): GameMode
    {
        return $this->gameMode;
    }

    public function setGameMode(GameMode $gameMode): void
    {
        $this->gameMode = $gameMode;
    }

    public function isMain(): bool
    {
        return $this->main;
    }

    public function setMain(bool $main): void
    {
        $this->main = $main;
    }

    public function getHiscores(): ?array
    {
        return $this->hiscores;
    }

    public function setHiscores(?array $hiscores): void
    {
        $this->hiscores = $hiscores;
    }

    public function getFetchedAt(): ?DateTimeImmutable
    {
        return $this->fetchedAt;
    }

    public function setFetchedAt(?DateTimeImmutable $fetchedAt): void
    {
        $this->fetchedAt = $fetchedAt;
    }

    public function isVerified(): bool
    {
        return $this->verified;
    }

    public function setVerified(bool $verified): void
    {
        $this->verified = $verified;
    }

    public function getChallengeSkill(): ?string
    {
        return $this->challengeSkill;
    }

    public function setChallengeSkill(?string $challengeSkill): void
    {
        $this->challengeSkill = $challengeSkill;
    }

    public function getChallengeXp(): ?int
    {
        return $this->challengeXp;
    }

    public function setChallengeXp(?int $challengeXp): void
    {
        $this->challengeXp = $challengeXp;
    }

    public function getChallengeExpiresAt(): ?DateTimeImmutable
    {
        return $this->challengeExpiresAt;
    }

    public function setChallengeExpiresAt(?DateTimeImmutable $challengeExpiresAt): void
    {
        $this->challengeExpiresAt = $challengeExpiresAt;
    }

    public function hasActiveChallenge(): bool
    {
        return $this->challengeSkill !== null
            && $this->challengeExpiresAt !== null
            && $this->challengeExpiresAt > new DateTimeImmutable();
    }

    public function hasExpiredChallenge(): bool
    {
        return $this->challengeSkill !== null
            && $this->challengeExpiresAt !== null
            && $this->challengeExpiresAt <= new DateTimeImmutable();
    }

    public function getSkills(): array
    {
        return $this->hiscores['skills'] ?? [];
    }

    public function getRankedActivities(): array
    {
        $activities = $this->hiscores['activities'] ?? [];
        return array_values(array_filter($activities, static fn (array $activity) => ($activity['score'] ?? -1) > 0));
    }

    public function getTotalLevel(): ?int
    {
        $overall = $this->getOverall();
        return $overall !== null ? (int)$overall['level'] : null;
    }

    public function getOverallRank(): ?int
    {
        $overall = $this->getOverall();
        return $overall !== null && (int)$overall['rank'] > 0 ? (int)$overall['rank'] : null;
    }

    public function getCombatLevel(): ?int
    {
        return $this->hiscores !== null ? CombatLevelCalculator::calculate($this->getSkills()) : null;
    }

    private function getOverall(): ?array
    {
        foreach ($this->getSkills() as $skill) {
            if (($skill['id'] ?? null) === 0) {
                return $skill;
            }
        }
        return null;
    }
}
