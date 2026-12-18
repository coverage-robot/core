<?php

declare(strict_types=1);

namespace App\Command;

use App\Client\CognitoClient;
use App\Exception\AuthenticationException;
use App\Model\Tokens;
use App\Service\AuthTokenServiceInterface;
use App\Service\UniqueIdGeneratorService;
use Packages\Contracts\Provider\Provider;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:new_project', description: 'Create a new project with tokens')]
final readonly class NewProjectCommand
{
    public function __construct(
        private CognitoClient $cognitoClient,
        private AuthTokenServiceInterface $authTokenService,
        private UniqueIdGeneratorService $uniqueIdGeneratorService
    ) {
    }

    /**
     * @throws AuthenticationException
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'The contact email for the project', name: 'email')]
        string $email,
        #[Argument(description: 'The repository the token belongs to', name: 'repository')]
        string $repository,
        #[Argument(description: 'The owner of the repository the token belongs to', name: 'owner')]
        string $owner,
        #[Argument(description: 'The VCS provider the repository belongs to', name: 'provider')]
        string $provider,
    ): int {
        $uploadToken = $this->authTokenService->createNewUploadToken();
        $graphToken = $this->authTokenService->createNewGraphToken();
        $created = $this->cognitoClient->createProject(
            Provider::from($provider),
            $owner,
            $repository,
            $this->uniqueIdGeneratorService->generate(),
            $email,
            new Tokens(
                $uploadToken,
                $graphToken
            )
        );

        if ($created) {
            $io->writeln(sprintf('New upload token: %s, New graph token: %s', $uploadToken, $graphToken));
            return Command::SUCCESS;
        }

        $io->writeln('Failed to create project');
        return Command::FAILURE;
    }
}
