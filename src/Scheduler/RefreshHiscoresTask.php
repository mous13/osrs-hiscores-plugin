<?php

declare(strict_types=1);

namespace Citadel\OsrsHiscoresPlugin\Scheduler;

use Citadel\OsrsHiscoresPlugin\Hiscores\Exception\HiscoresUnavailableException;
use Citadel\OsrsHiscoresPlugin\Hiscores\Exception\PlayerNotFoundException;
use Citadel\OsrsHiscoresPlugin\Repository\OsrsAccountRepository;
use Citadel\OsrsHiscoresPlugin\Service\OsrsAccountService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Scheduler\Attribute\AsCronTask;

#[AsCommand('osrs:hiscores:refresh')]
#[AsCronTask('0 */6 * * *', jitter: 1800)]
class RefreshHiscoresTask
{
    public function __construct(
        private readonly OsrsAccountRepository $accountRepository,
        private readonly OsrsAccountService $accountService,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function __invoke(): int
    {
        foreach ($this->accountRepository->findAll() as $account) {
            try {
                $this->accountService->refresh($account);
            } catch (PlayerNotFoundException | HiscoresUnavailableException $ex) {
                $this->logger->warning('Unable to refresh OSRS hiscores for "{username}": {message}', [
                    'username' => $account->getUsername(),
                    'message' => $ex->getMessage(),
                ]);
            }
        }

        return Command::SUCCESS;
    }
}
