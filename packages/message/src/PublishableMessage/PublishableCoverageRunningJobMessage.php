<?php

declare(strict_types=1);

namespace Packages\Message\PublishableMessage;

use DateTimeImmutable;
use Override;
use Packages\Contracts\PublishableMessage\PublishableMessage;
use Packages\Event\Model\EventInterface;

final readonly class PublishableCoverageRunningJobMessage implements PublishableCheckRunMessageInterface
{
    public function __construct(
        private EventInterface $event,
        private DateTimeImmutable $validUntil = new DateTimeImmutable(),
    ) {
    }

    #[Override]
    public function getEvent(): EventInterface
    {
        return $this->event;
    }

    #[Override]
    public function getValidUntil(): DateTimeImmutable
    {
        return $this->validUntil;
    }

    #[Override]
    public function getStatus(): PublishableCheckRunStatus
    {
        return PublishableCheckRunStatus::IN_PROGRESS;
    }

    #[Override]
    public function getType(): PublishableMessage
    {
        return PublishableMessage::COVERAGE_RUNNING_JOB;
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
                $this->event->getCommit()
            ])
        );
    }

    #[Override]
    public function __toString(): string
    {
        return sprintf(
            'PublishableCoverageRunningJobMessage#%s-%s-%s',
            $this->event->getOwner(),
            $this->event->getRepository(),
            $this->event->getCommit()
        );
    }
}
