<?php

declare(strict_types=1);

namespace App\Service;

/** Logs domain events through Monolog (swappable via NotifierInterface). */
final class LogNotifier implements NotifierInterface
{
    public function __construct(private readonly \Psr\Log\LoggerInterface $logger)
    {
    }

    public function notify(string $message): void
    {
        // Messages must never contain passwords, tokens or other PII.
        $this->logger->info($message);
    }
}
