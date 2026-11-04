<?php

namespace App\Exceptions;

use DomainException;

/**
 * Se intentó un paso del flujo PQRS que no aplica al estado actual del ticket
 * (ej. aprobar una cotización de un ticket ya cerrado). El mensaje es apto para
 * mostrarse al usuario.
 */
class InvalidPqrsTransition extends DomainException
{
}
