<?php

declare(strict_types=1);

namespace App\Model\Webhook;

use Override;

abstract class AbstractWebhook implements WebhookInterface
{
    #[Override]
    public function __toString(): string
    {
        return sprintf(
            'Webhook#%s-%s-%s',
            $this->getProvider()->value,
            $this->getOwner(),
            $this->getRepository()
        );
    }

    #[Override]
    public function getMessageGroup(): string
    {
        return hash(
            'sha256',
            implode(
                '',
                [
                    $this->getProvider()->value,
                    $this->getOwner(),
                    $this->getRepository()
                ]
            )
        );
    }
}
