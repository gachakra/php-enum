<?php
/**
 * Created by IntelliJ IDEA.
 * User: gachakra
 * Date: 2020/03/29
 * Time: 17:00
 */

declare(strict_types=1);

namespace Tests\ClassBased\BasicMethods;

use Notonza\PhpEnumEx\ClassBased\Enum;

/**
 * Class EnumWithProtectedConstructor
 * @package Tests
 *
 * @method static self ELEMENT1
 * @method static self ELEMENT2
 */
class EnumWithProtectedConstructor extends Enum {

    const ELEMENT1 = 'element1';
    const ELEMENT2 = 'element2';
}
