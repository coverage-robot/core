<?php

declare(strict_types=1);

namespace Packages\Message\PublishableMessage;

use Countable;
use DateTimeInterface;
use Override;
use Packages\Contracts\PublishableMessage\PublishableMessage;
use Packages\Event\Model\EventInterface;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class PublishableMessageCollection implements PublishableMessageInterface, Countable
{
    /**
     * @param PublishableMessageInterface[] $messages
     */
    public function __construct(
        private EventInterface $event,
        #[Assert\NotBlank]
        #[Assert\All([
            new Assert\Type(type: PublishableMessageInterface::class)
        ])]
        private array $messages,
    ) {
    }

    /**
     * @return PublishableMessageInterface[]
     */
    public function getMessages(): array
    {
        return $this->messages;
    }

    #[Override]
    public function getEvent(): EventInterface
    {
        return $this->event;
    }

    #[Override]
    public function getValidUntil(): DateTimeInterface
    {
        /** @var non-empty-array<array-key, DateTimeInterface> $allMessageValidUntilDates */
        $allMessageValidUntilDates = array_map(
            static fn(PublishableMessageInterface $message): DateTimeInterface => $message->getValidUntil(),
            $this->messages
        );

        return max($allMessageValidUntilDates);
    }

    #[Override]
    public function getType(): PublishableMessage
    {
        return PublishableMessage::COLLECTION;
    }

    #[Override]
    public function getMessageGroup(): string
    {
        return hash(
            'sha256',
            implode('', [
                $this->event->getProvider()->value,
                $this->event->getOwner(),
                $this->event->getRepository(),
                $this->event->getPullRequest() ?? $this->event->getCommit()
            ])
        );
    }

    #[Override]
    public function __toString(): string
    {
        return 'PublishableMessageCollection#' . $this->getValidUntil()->format(DateTimeInterface::ATOM);
    }

    #[Override]
    public function count(): int
    {
        return count($this->messages);
    }
}
