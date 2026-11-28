<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when a student's file cannot be withdrawn or its refund cannot be confirmed.
 */
class StudentWithdrawalException extends RuntimeException {}
