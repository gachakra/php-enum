<?php
/**
 * Created by IntelliJ IDEA.
 * User: gachakra
 * Date: 2020-01-13
 * Time: 14:25
 */
declare(strict_types=1);


namespace Notonza\PhpEnumEx\ClassBased\Exceptions;


use DomainException;

/**
 * Indicates an unknown class-based enum name or value, or a value-map key collision.
 */
class EnumDomainException extends DomainException {

}