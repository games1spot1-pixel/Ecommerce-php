<?php

declare(strict_types=1);

namespace App\Service;

/** Contract for notifying about domain events (kept tiny and swappable). */
interface NotifierInterface
{
    public function notify(string $message): void;
}
