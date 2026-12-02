<?php
/**
 * Created by IntelliJ IDEA.
 * User: gachakra
 * Date: 2019-06-23
 * Time: 11:11
 */

declare(strict_types=1);


namespace Notonza\PhpEnumEx\ClassBased\Exceptions;


use BadMethodCallException;

/**
 * Indicates that an enum-specific static method was called on the abstract root Enum.
 */
class RootEnumMethodCallException extends BadMethodCallException {

}