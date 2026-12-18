<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Enum\QueryParameter;
use App\Exception\QueryException;
use App\Model\CarryforwardTag;
use App\Model\QueryParameterBag;
use App\Model\ReportWaypoint;
use App\Query\QueryInterface;
use App\Query\Result\QueryResultInterface;
use App\Service\QueryBuilderService;
use DateTimeImmutable;
use Doctrine\SqlFormatter\NullHighlighter;
use Doctrine\SqlFormatter\SqlFormatter;
use Iterator;
use Packages\Contracts\Provider\Provider;
use Packages\Contracts\Tag\Tag;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\Exception;
use Spatie\Snapshots\MatchesSnapshots;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Serializer\Serializer;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class QueryBuilderServiceTest extends KernelTestCase
{
    use MatchesSnapshots;

    public function testBuildFormatsQuery(): void
    {
        $queryParameters = QueryParameterBag::fromWaypoint(
            new ReportWaypoint(
                provider: Provider::GITHUB,
                projectId: 'mock-project',
                owner: 'mock-owner',
                repository: 'mock-repository',
                ref: 'mock-ref',
                commit: 'mock-commit',
                history: [],
                diff: [],
                pullRequest: 6
            )
        )
            ->set(
                QueryParameter::CARRYFORWARD_TAGS,
                [
                    new CarryforwardTag(
                        'mock-tag',
                        'mock-commit',
                        [100],
                        [new DateTimeImmutable()]
                    )
                ]
            );

        $mockQuery = $this->createMock(QueryInterface::class);
        $mockQuery->method('getQuery')
            ->willReturn('SELECT * FROM `mock-table` WHERE commit = "mock-commit" AND provider = "github"');
        $mockQuery->method('parseResults')
            ->willReturn($this->createStub(QueryResultInterface::class));

        $queryBuilder = new QueryBuilderService(
            new SqlFormatter(
                new NullHighlighter()
            ),
            $this->createStub(Serializer::class),
            $this->createStub(ValidatorInterface::class)
        );

        $this->assertMatchesTextSnapshot(
            $queryBuilder->build(
                $mockQuery,
                $queryParameters
            )
        );
    }

    public function testBuildValidatesQueryParameters(): void
    {
        $queryParameters = new QueryParameterBag();
        $queryParameters->set(QueryParameter::PROVIDER, Provider::GITHUB);

        $queryBuilder = new QueryBuilderService(
            new SqlFormatter(
                new NullHighlighter()
            ),
            $this->createStub(Serializer::class),
            $this->getContainer()->get(ValidatorInterface::class)
        );

        $mockQuery = $this->createMock(QueryInterface::class);
        $mockQuery->method('getQuery')
            ->willReturn('');
        $mockQuery->method('parseResults')
            ->willReturn($this->createStub(QueryResultInterface::class));

        $mockQuery->expects($this->once())
            ->method('getQueryParameterConstraints')
            ->willReturn([
                QueryParameter::PROVIDER->value => new Assert\IdenticalTo(value: 'not-a-provider')
            ]);

        $this->expectException(QueryException::class);

        $queryBuilder->build(
            $mockQuery,
            $queryParameters
        );
    }

    /**
     * @param array<value-of<QueryParameter>, string> $parameters
     *
     * @throws Exception
     */
    #[DataProvider('hashProvider')]
    public function testHashingIsPredictableRegardlessOfArrayOrder(
        string $queryClass,
        array $parameters,
        string $expectedHash
    ): void {
        $parameterBag = new QueryParameterBag();
        foreach ($parameters as $parameter => $value) {
            $parameterBag->set(
                QueryParameter::from($parameter),
                $value
            );
        }

        $queryBuilder = new QueryBuilderService(
            new SqlFormatter(
                new NullHighlighter()
            ),
            $this->getContainer()->get(SerializerInterface::class),
            $this->createStub(ValidatorInterface::class)
        );

        $hash = $queryBuilder->hash($queryClass, $parameterBag);

        $this->assertSame($expectedHash, $hash);
    }

    /**
     * @return Iterator<list{ string, array<value-of<QueryParameter>, string>, string }>
     */
    public static function hashProvider(): Iterator
    {
        yield [
            'some-class',
            [
                QueryParameter::OWNER->value => 'some-value-1',
                QueryParameter::REPOSITORY->value => 'some-value-2',
                QueryParameter::PROVIDER->value => 'some-value-3',
                QueryParameter::LIMIT->value => 'some-value-4'
            ],
            '5d2d1fbb64df65bb95451f82b87d59f8ce9d29ade49fef92877699da311a1dd1'
        ];

        yield [
            'some-class',
            [
                QueryParameter::LIMIT->value => 'some-value-4',
                QueryParameter::OWNER->value => 'some-value-1',
                QueryParameter::PROVIDER->value => 'some-value-3',
                QueryParameter::REPOSITORY->value => 'some-value-2'
            ],
            '5d2d1fbb64df65bb95451f82b87d59f8ce9d29ade49fef92877699da311a1dd1'
        ];

        yield [
            'some-class',
            [
                QueryParameter::LIMIT->value => 'some-value-4',
                QueryParameter::OWNER->value => 'some-value-1',
                QueryParameter::PROVIDER->value => 'some-value-3',
                QueryParameter::COMMIT->value => ['commit-1', 'commit-2', 'commit-3']
            ],
            '1c5ff3dc804307df3418abdbd26c97e52b823a419b8130492ccff8aa48548c74'
        ];

        yield [
            'some-class',
            [
                QueryParameter::LIMIT->value => 'some-value-4',
                QueryParameter::OWNER->value => 'some-value-1',
                QueryParameter::PROVIDER->value => 'some-value-3',
                QueryParameter::COMMIT->value => ['commit-1', 'commit-3', 'commit-2']
            ],
            '1c5ff3dc804307df3418abdbd26c97e52b823a419b8130492ccff8aa48548c74'
        ];

        yield [
            'some-class-2',
            [
                QueryParameter::LIMIT->value => 'some-value-4',
                QueryParameter::OWNER->value => 'some-value-1',
                QueryParameter::PROVIDER->value => 'some-value-3',
                QueryParameter::COMMIT->value => ['commit-1', 'commit-3', 'commit-2']
            ],
            '6e1c13256cd725610d0f71a61159174bdc6ec7177e454d324dcf5e7b3a12b2c7'
        ];

        yield [
            'some-class-3',
            [
                QueryParameter::OWNER->value => 'some-value-1',
                QueryParameter::PROVIDER->value => 'some-value-3',
                QueryParameter::CARRYFORWARD_TAGS->value => [
                    new Tag('tag-1', 'commit-1', [12]),
                    new Tag('tag-2', 'commit-1', [12]),
                    new Tag('tag-3', 'commit-3', [12]),
                ]
            ],
            'e86dd8231c5d5fc9628404bbf80ab76bf98cf6ba22e4bee38807b67f68622bad'
        ];

        yield [
            'some-class-3',
            [
                QueryParameter::OWNER->value => 'some-value-1',
                QueryParameter::PROVIDER->value => 'some-value-3',
                QueryParameter::CARRYFORWARD_TAGS->value => [
                    new Tag('tag-1', 'commit-1', [12]),
                    new Tag('tag-3', 'commit-3', [12]),
                    new Tag('tag-2', 'commit-1', [12]),
                ]
            ],
            'e86dd8231c5d5fc9628404bbf80ab76bf98cf6ba22e4bee38807b67f68622bad'
        ];

        yield [
            'some-class-4',
            [
                QueryParameter::OWNER->value => 'some-value-1',
                QueryParameter::PROVIDER->value => 'some-value-3',
                QueryParameter::LINES->value => [
                    'file-1' => [1, 2, 3],
                    'file-2' => [4, 5, 6]
                ]
            ],
            '36f18c061aa0be92c219740a84b034707e12551490ad1a7199a81bee0b3b26a6'
        ];

        yield [
            'some-class-4',
            [
                QueryParameter::OWNER->value => 'some-value-1',
                QueryParameter::PROVIDER->value => 'some-value-3',
                QueryParameter::LINES->value => [
                    'file-1' => [2, 1, 3],
                    'file-2' => [4, 6, 5]
                ]
            ],
            '36f18c061aa0be92c219740a84b034707e12551490ad1a7199a81bee0b3b26a6'
        ];

        yield [
            'some-class-4',
            [
                QueryParameter::OWNER->value => 'some-value-1',
                QueryParameter::PROVIDER->value => 'some-value-3',
                QueryParameter::LINES->value => [
                    'file-2' => [4, 6, 5],
                    'file-1' => [2, 1, 3],
                ]
            ],
            '36f18c061aa0be92c219740a84b034707e12551490ad1a7199a81bee0b3b26a6'
        ];
    }
}
