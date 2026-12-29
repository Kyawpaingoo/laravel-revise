<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The payment gateway is not configured, unreachable or refused a request.
 */
class PaymentGatewayException extends RuntimeException {}
