<?php

namespace App\Exceptions;

use RuntimeException;

/** Base class for every business-rule violation. Controllers catch this and show the message as a toast. */
class PosException extends RuntimeException
{
}
