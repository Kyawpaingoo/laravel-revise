<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A payment notification is malformed or was not signed by the gateway.
 */
class InvalidPaymentNotificationException extends RuntimeException {}
