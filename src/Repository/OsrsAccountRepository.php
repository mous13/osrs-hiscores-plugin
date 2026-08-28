<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Repository;

use Citadel\OsrsHiscoresPlugin\Entity\OsrsAccount;
use Forumify\Core\Entity\User;
use Forumify\Core\Repository\AbstractRepository;

/**
 * @extends AbstractRepository<OsrsAccount>
 */
class OsrsAccountRepository extends AbstractRepository
{
    public static function getEntityClass(): string
    {
        return OsrsAccount::class;
    }

    public function findMainByUser(User $user): ?OsrsAccount
    {
        return $this->findOneBy(['user' => $user, 'main' => true]);
    }

    public function findVerifiedMainByUser(User $user): ?OsrsAccount
    {
        return $this->findOneBy(['user' => $user, 'main' => true, 'verified' => true]);
    }

    /**
     * @return array<OsrsAccount>
     */
    public function findVerifiedByUser(User $user): array
    {
        return $this->findBy(['user' => $user, 'verified' => true], ['main' => 'DESC', 'createdAt' => 'ASC']);
    }

    /**
     * @return array<OsrsAccount>
     */
    public function findByUser(User $user): array
    {
        return $this->findBy(['user' => $user], ['main' => 'DESC', 'createdAt' => 'ASC']);
    }

    public function findByNormalizedUsername(string $normalizedUsername): ?OsrsAccount
    {
        return $this->findOneBy(['normalizedUsername' => $normalizedUsername]);
    }
}
