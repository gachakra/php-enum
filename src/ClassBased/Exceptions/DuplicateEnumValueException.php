<?php
/**
 * Created by IntelliJ IDEA.
 * User: gachakra
 * Date: 2019-06-23
 * Time: 11:11
 */

declare(strict_types=1);


namespace Notonza\PhpEnumEx\ClassBased\Exceptions;


use LogicException;

/**
 * Indicates that multiple constants of a class-based enum have the same value.
 */
class DuplicateEnumValueException extends LogicException {

}