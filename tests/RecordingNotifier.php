<?php

declare(strict_types=1);

namespace Tests;

/** Records notifications instead of sending them. */
final class RecordingNotifier implements \App\Service\NotifierInterface
{
    /** @var list<string> */
    public array $messages = [];

    public function notify(string $message): void
    {
        $this->messages[] = $message;
    }
}
