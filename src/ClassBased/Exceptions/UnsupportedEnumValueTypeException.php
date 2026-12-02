<?php
/**
 * Created by IntelliJ IDEA.
 * User: gachakra
 * Date: 2019-08-26
 * Time: 22:56
 */

declare(strict_types=1);


namespace Notonza\PhpEnumEx\ClassBased\Exceptions;


use LogicException;

/**
 * Indicates a class-based enum constant with an unsupported type or a NAN value.
 */
class UnsupportedEnumValueTypeException extends LogicException {

}