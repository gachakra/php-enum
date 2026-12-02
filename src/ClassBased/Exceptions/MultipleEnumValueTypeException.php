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
 * Indicates that non-null constants of a class-based enum have different value types.
 */
class MultipleEnumValueTypeException extends LogicException {

}