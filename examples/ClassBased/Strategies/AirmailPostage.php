<?php
/**
 * Created by IntelliJ IDEA.
 * User: gachakra
 * Date: 2019-06-22
 * Time: 23:54
 */

declare(strict_types=1);

namespace Examples\ClassBased\Strategies;

require_once __DIR__ . "/../../../vendor/autoload.php";

use OutOfRangeException;
use Notonza\PhpEnumEx\ClassBased\Enum;
use Notonza\PhpEnumEx\ClassBased\Exceptions\EnumDomainException;


/**
 * it could be odd that destinations get mail and create postage with it.
 * just a simple simple example.
 *
 * Interface Destination
 * @package Examples\ClassBased\Strategies
 */
interface Destination {

    public function postage(Mail $mail): Postage;
}

interface WeightType {

    public static function fromGrams(int $grams): WeightType;
}

interface Mail {

    public function weightType(): WeightType;
}

/**
 * Interface Postage (from Japan to overseas)
 */
interface Postage {

    public function rates(): int;

    public function add(Postage $postage): Postage;
}

/**
 * from Japan
 *
 * @method static static AFRICA()
 * @method static static ASIA()
 * @method static static EUROPE()
 * @method static static NORTH_AMERICA()
 * @method static static SOUTH_AMERICA()
 * @method static static ANTARCTICA()
 * @method static static AUSTRALIA()
 */
final class AirmailDestination extends Enum implements Destination {

    private const string AFRICA        = 'Africa';
    private const string ASIA          = 'Asia';
    private const string EUROPE        = 'Europe';
    private const string NORTH_AMERICA = 'North America';
    private const string SOUTH_AMERICA = 'South America';
    private const string ANTARCTICA    = 'Antarctica';
    private const string AUSTRALIA     = 'Australia';

    /** @return AirmailPostage */
    public function postage(Mail $mail): Postage {

        switch ($this) {
            case self::ASIA():
                return LowestAirmailPostage::of($mail);

            case self::EUROPE():
            case self::NORTH_AMERICA():
            case self::AUSTRALIA():
                return MiddleAirmailPostage::of($mail);

            case self::AFRICA():
            case self::SOUTH_AMERICA():
                return HighestAirmailPostage::of($mail);

            default:
                throw new EnumDomainException("Airmail unsupported for $this");
        }
    }
}

/**
 * Class Weight
 * @method static static UP_TO_25_GRAMS()
 * @method static static UP_TO_50_GRAMS()
 */
final class AirmailWeightType extends Enum implements WeightType {

    private const int UP_TO_25_GRAMS = 25;
    private const int UP_TO_50_GRAMS = 50;

    public static function fromGrams(int $grams): self {
        if ($grams <= self::UP_TO_25_GRAMS) {
            return self::UP_TO_25_GRAMS();
        }
        if ($grams <= self::UP_TO_50_GRAMS) {
            return self::UP_TO_50_GRAMS();
        }

        throw new OutOfRangeException(
            "Airmail weight of $grams g exceeds the " . self::UP_TO_50_GRAMS . ' g limit',
        );
    }
}


class Airmail implements Mail {

    private int        $grams;
    private WeightType $weightType;

    public static function fromGrams(int $grams): self {
        return new self($grams, AirmailWeightType::fromGrams($grams));
    }

    private function __construct(int $grams, WeightType $weightType) {
        $this->grams = $grams;
        $this->weightType = $weightType;
    }

    public function weightType(): WeightType {
        return $this->weightType;
    }
}


class AirmailPostage implements Postage {

    protected int $jpy;

    protected function __construct(int $jpy) {
        $jpy < 0
        && throw new OutOfRangeException("Airmail postage of $jpy JPY is below zero");

        $this->jpy = $jpy;
    }

    public function rates(): int {
        return $this->jpy;
    }

    public function add(Postage $added): Postage {
        return new self($this->rates() + $added->rates());
    }
}


trait CalculatePostageByWeight {

    public static function of(Mail $mail): static {
        return new static(static::calculateBy($mail->weightType()));
    }

    protected abstract static function calculateBy(WeightType $weight): int;
}


class LowestAirmailPostage extends AirmailPostage {

    use CalculatePostageByWeight;

    protected static function calculateBy(WeightType $weight): int {

        // switch compares weights with ==, just like Enum::is(). Equal clones also match.
        switch ($weight) {
            case AirmailWeightType::UP_TO_25_GRAMS():
                return 90;
            case AirmailWeightType::UP_TO_50_GRAMS():
                return 160;
            default:
                throw new EnumDomainException('Unsupported airmail weight type ' . $weight::class);
        }
    }
}


class MiddleAirmailPostage extends AirmailPostage {

    use CalculatePostageByWeight;

    protected static function calculateBy(WeightType $weight): int {

        switch ($weight) {
            case AirmailWeightType::UP_TO_25_GRAMS():
                return 110;
            case AirmailWeightType::UP_TO_50_GRAMS():
                return 190;
            default:
                throw new EnumDomainException('Unsupported airmail weight type ' . $weight::class);
        }
    }
}


class HighestAirmailPostage extends AirmailPostage {

    use CalculatePostageByWeight;

    protected static function calculateBy(WeightType $weight): int {

        switch ($weight) {
            case AirmailWeightType::UP_TO_25_GRAMS():
                return 130;
            case AirmailWeightType::UP_TO_50_GRAMS():
                return 230;
            default:
                throw new EnumDomainException('Unsupported airmail weight type ' . $weight::class);
        }
    }
}


/**
 * Usage
 */
{
    $postage = AirmailDestination::AFRICA()->postage(Airmail::fromGrams(48))
        ->add(AirmailDestination::ASIA()->postage(Airmail::fromGrams(24)))
        ->add(AirmailDestination::EUROPE()->postage(Airmail::fromGrams(32)));

    assert($postage->rates() === 510);
}
