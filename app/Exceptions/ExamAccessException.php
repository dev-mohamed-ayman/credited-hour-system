<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A student-facing refusal on the exam platform. The message is always safe
 * (and meant) to be shown to the student as-is.
 */
class ExamAccessException extends RuntimeException {}
