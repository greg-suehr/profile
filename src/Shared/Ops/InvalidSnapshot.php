<?php

declare(strict_types=1);

namespace App\Shared\Ops;

/**
 * The ingest payload is malformed. The message is safe to show to the client (it names the bad field).
 */
final class InvalidSnapshot extends \InvalidArgumentException
{
}
