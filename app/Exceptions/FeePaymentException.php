<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown to roll back a ticket payment that can no longer go through as shown to the
 * cashier, such as tickets another cashier paid a moment earlier.
 */
class FeePaymentException extends RuntimeException {}
