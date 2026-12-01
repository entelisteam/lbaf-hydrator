<?php
declare(strict_types=1);

namespace EntelisTeam\Lbaf\Hydrator\Tests\ErrorPaths;

use EntelisTeam\Lbaf\Hydrator\Attribute\ArrayTypeOf;
use EntelisTeam\Lbaf\Hydrator\Exception\ArgumentTypeException;
use EntelisTeam\Lbaf\Hydrator\Exception\RequiredArgumentException;
use EntelisTeam\Lbaf\Hydrator\Hydrator;
use EntelisTeam\Lbaf\Hydrator\Internal\HydratorEngine;
use LogicException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionFunction;
use ReflectionParameter;

class TypeMismatchItem
{
    public function __construct(
        public string $name,
        public int $count = 0,
    ) {}
}

class TypeMismatchContainer
{
    /**
     * @var int[]
     */
    #[ArrayTypeOf('int')]
    public array $numbers = [];
}

class TypeMismatchUnionRequired
{
    public function __construct(
        public int|string $value,
    ) {}
}

#[CoversClass(HydratorEngine::class)]
final class TypeMismatchTest extends TestCase
{
    private static function param(callable $fn): ReflectionParameter
    {
        return (new ReflectionFunction($fn(...)))->getParameters()[0];
    }

    public static function invalidValuesProvider(): array
    {
        $arrayOfItems = static fn(?array $x) => null;
        $item = static fn(?TypeMismatchItem $x) => null;
        $int = static fn(int $x) => null;
        $string = static fn(string $x) => null;

        return [
            'string instead of array' => [$arrayOfItems, 'abc', '"x" must be of type ?array<TypeMismatchItem>, string given'],
            'int instead of array' => [$arrayOfItems, 5, '"x" must be of type ?array<TypeMismatchItem>, int given'],
            'bool instead of array' => [$arrayOfItems, true, '"x" must be of type ?array<TypeMismatchItem>, bool given'],
            'object instead of array' => [$arrayOfItems, (object)['a' => 1], '"x" must be of type ?array<TypeMismatchItem>, stdClass given'],
            'scalar instead of DTO' => [$item, 'abc', '"x" must be of type ?' . TypeMismatchItem::class . ', string given'],
            'array instead of int' => [$int, ['1'], '"x" must be of type int, array given'],
            'array instead of string' => [$string, ['a'], '"x" must be of type string, array given'],
        ];
    }

    #[DataProvider('invalidValuesProvider')]
    public function testInvalidTopLevelValueThrowsArgumentTypeException(callable $fn, mixed $value, string $message): void
    {
        $this->expectException(ArgumentTypeException::class);
        $this->expectExceptionMessage($message);

        HydratorEngine::hydrateValue(self::param($fn), $value, TypeMismatchItem::class);
    }

    public function testValidArrayValuesStillWork(): void
    {
        $arrayParam = self::param(static fn(?array $x) => null);

        self::assertSame([], HydratorEngine::hydrateValue($arrayParam, []));
        self::assertSame(['19:00'], HydratorEngine::hydrateValue($arrayParam, ['19:00']));
        self::assertSame(['a' => 1], HydratorEngine::hydrateValue(self::param(static fn($x) => null), ['a' => 1]));
    }

    public function testUnionTypeIsDeveloperError(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Type "string|int" of "x" is not supported');

        HydratorEngine::hydrateValue(self::param(static fn(int|string $x) => null), '1');
    }

    public function testArrayInsteadOfScalarInNestedProperty(): void
    {
        $this->expectException(ArgumentTypeException::class);
        $this->expectExceptionMessage('value must be of type int, array given at path: (TypeMismatchItem)->count');

        (new Hydrator(TypeMismatchItem::class))->hydrateObject(['name' => 'a', 'count' => [1]]);
    }

    public function testArrayInsteadOfScalarInArrayItem(): void
    {
        $this->expectException(ArgumentTypeException::class);
        $this->expectExceptionMessage('at path: (TypeMismatchContainer)->numbers[]');

        (new Hydrator(TypeMismatchContainer::class))->hydrateObject(['numbers' => [1, [2]]]);
    }

    public function testArrayInsteadOfScalarInArrayItemIsSkippedWhenAllowed(): void
    {
        $result = (new Hydrator(TypeMismatchContainer::class))->hydrateObject(['numbers' => ['1', [2], '3']], true);

        self::assertSame([1, 3], $result->numbers);
    }

    public function testRequiredArgumentMessageWorksWithUnionType(): void
    {
        $this->expectException(RequiredArgumentException::class);
        $this->expectExceptionMessage('Required argument "value" (string|int) is missing or invalid');

        (new Hydrator(TypeMismatchUnionRequired::class))->hydrateObject([]);
    }
}
