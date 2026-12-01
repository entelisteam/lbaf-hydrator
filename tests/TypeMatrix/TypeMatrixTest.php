<?php
declare(strict_types=1);

namespace EntelisTeam\Lbaf\Hydrator\Tests\TypeMatrix;

use EntelisTeam\Lbaf\Hydrator\Exception\HydrationException;
use EntelisTeam\Lbaf\Hydrator\Hydrator;
use EntelisTeam\Lbaf\Hydrator\Internal\HydratorEngine;
use EntelisTeam\Lbaf\Hydrator\Tests\TypeMatrix\_dto as F;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use stdClass;

require_once __DIR__ . '/_dto/TypeMatrixFixtures.php';

/**
 * Полная матрица «ожидаемый тип × переданное значение» на трёх уровнях:
 *  - top   — HydratorEngine::hydrateValue (параметр метода, так работает Inject)
 *  - field — поле DTO
 *  - item  — элемент массива с ArrayTypeOf
 *
 * BAD — HydrationException (в Inject превращается в 400). Остальное — ожидаемое значение (сравнение строгое).
 * Любое изменение поведения гидратора на несовпадающих типах должно отражаться в этой таблице.
 */
#[CoversClass(HydratorEngine::class)]
final class TypeMatrixTest extends TestCase
{
    private const BAD = 'BAD';

    /**
     * Порядок совпадает с колонками в expectations()
     */
    private static function values(): array
    {
        return [
            '"abc"' => 'abc',
            '"5"' => '5',
            '5' => 5,
            '1.5' => 1.5,
            'true' => true,
            '[]' => [],
            '["a"]' => ['a'],
            '{k:v} array' => ['k' => 'v'],
            'stdClass{}' => new stdClass(),
            'stdClass{name:x}' => (object)['name' => 'x'],
        ];
    }

    /**
     * Тип => [класс поля, класс элемента массива (null — элемент-массив не поддерживается), ArrayTypeOf для top, ожидания]
     */
    private static function expectations(): array
    {
        $B = self::BAD;
        $optEmpty = new F\MatrixOptionalDto();
        $optX = new F\MatrixOptionalDto();
        $optX->name = 'x';

        return [
            //              "abc"   "5"     5       1.5     true    []         ["a"]      {k:v}      {}         {name:x}
            'int' => [F\FieldInt::class, F\ItemInt::class, 'mixed',
                [0, 5, 5, 1, 1, $B, $B, $B, $B, $B]],
            'float' => [F\FieldFloat::class, F\ItemFloat::class, 'mixed',
                [0.0, 5.0, 5.0, 1.5, 1.0, $B, $B, $B, $B, $B]],
            'string' => [F\FieldString::class, F\ItemString::class, 'mixed',
                ['abc', '5', '5', '1.5', '1', $B, $B, $B, $B, $B]],
            'bool' => [F\FieldBool::class, F\ItemBool::class, 'mixed',
                [false, false, false, false, true, $B, $B, $B, $B, $B]],
            'string enum' => [F\FieldStringEnum::class, F\ItemStringEnum::class, 'mixed',
                [$B, $B, $B, $B, $B, $B, $B, $B, $B, $B]],
            //скаляры приводятся к int: 1.5 и true дают 1
            'int enum' => [F\FieldIntEnum::class, F\ItemIntEnum::class, 'mixed',
                [$B, $B, $B, F\MatrixIntEnum::One, F\MatrixIntEnum::One, $B, $B, $B, $B, $B]],
            'unit enum' => [F\FieldUnitEnum::class, F\ItemUnitEnum::class, 'mixed',
                [$B, $B, $B, $B, $B, $B, $B, $B, $B, $B]],
            'dto' => [F\FieldDto::class, F\ItemDto::class, 'mixed',
                [$B, $B, $B, $B, $B, $B, $B, $B, $B, new F\MatrixDto('x')]],
            //["a"] → пустой DTO: см. ListInsteadOfObjectTest (TODO)
            'optional dto' => [F\FieldOptionalDto::class, F\ItemOptionalDto::class, 'mixed',
                [$B, $B, $B, $B, $B, $optEmpty, $optEmpty, $optEmpty, $optEmpty, $optX]],
            //{k:v} → ключи теряются: см. AssociativeArrayKeysTest
            'array' => [F\FieldArray::class, null, 'mixed',
                [$B, $B, $B, $B, $B, [], ['a'], ['v'], $B, $B]],
            'array<int>' => [F\FieldArrayOfInt::class, null, 'int',
                [$B, $B, $B, $B, $B, [], [0], [0], $B, $B]],
            'array<dto>' => [F\FieldArrayOfDto::class, null, F\MatrixDto::class,
                [$B, $B, $B, $B, $B, [], $B, $B, $B, $B]],
            'mixed' => [F\FieldMixed::class, F\ItemMixed::class, 'mixed',
                ['abc', '5', 5, 1.5, true, [], ['a'], ['k' => 'v'], new stdClass(), (object)['name' => 'x']]],
        ];
    }

    public static function matrixProvider(): iterable
    {
        $valueLabels = array_keys(self::values());
        $values = array_values(self::values());

        foreach (self::expectations() as $type => [$fieldClass, $itemClass, $arrayTypeOf, $expected]) {
            foreach ($values as $i => $value) {
                $label = $type . ' <- ' . $valueLabels[$i];
                yield 'top: ' . $label => ['top', $fieldClass, $arrayTypeOf, $value, $expected[$i]];
                yield 'field: ' . $label => ['field', $fieldClass, $arrayTypeOf, $value, $expected[$i]];
                if ($itemClass !== null) {
                    yield 'item: ' . $label => ['item', $itemClass, $arrayTypeOf, $value, $expected[$i]];
                }
            }
        }
    }

    #[DataProvider('matrixProvider')]
    public function testMatrix(string $level, string $class, string $arrayTypeOf, mixed $value, mixed $expected): void
    {
        $hydrate = match ($level) {
            'top' => fn() => HydratorEngine::hydrateValue(
                (new ReflectionMethod($class, '__construct'))->getParameters()[0],
                $value,
                $arrayTypeOf,
            ),
            'field' => fn() => (new Hydrator($class))->hydrateObject(['x' => $value])->x,
            'item' => fn() => (new Hydrator($class))->hydrateObject(['x' => [$value]])->x[0],
        };

        if ($expected === self::BAD) {
            $this->expectException(HydrationException::class);
            $hydrate();
            return;
        }

        $actual = $hydrate();
        if (is_object($expected) && !($expected instanceof \UnitEnum)) {
            self::assertEquals($expected, $actual);
            self::assertSame($expected::class, $actual::class);
        } else {
            self::assertSame($expected, $actual);
        }
    }
}
