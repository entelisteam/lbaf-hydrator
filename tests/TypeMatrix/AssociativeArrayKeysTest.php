<?php
declare(strict_types=1);

namespace EntelisTeam\Lbaf\Hydrator\Tests\TypeMatrix;

use EntelisTeam\Lbaf\Hydrator\Hydrator;
use EntelisTeam\Lbaf\Hydrator\Internal\HydratorEngine;
use EntelisTeam\Lbaf\Hydrator\Tests\TypeMatrix\_dto as F;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

require_once __DIR__ . '/_dto/TypeMatrixFixtures.php';

/**
 * Ключи ассоциативного массива теряются при гидрации в array: {"ru": "..", "en": ".."} → [0 => .., 1 => ..].
 * Так ведёт себя createArrayFromData (собирает результат через $result[]), в том числе без ArrayTypeOf.
 * Исключение — mixed: значение передаётся как есть. Тест фиксирует текущее поведение.
 */
#[CoversClass(HydratorEngine::class)]
final class AssociativeArrayKeysTest extends TestCase
{
    private const DATA = ['ru' => 'Привет', 'en' => 'Hello'];

    public function testTopLevelArrayLosesKeys(): void
    {
        $param = (new ReflectionMethod(F\FieldArray::class, '__construct'))->getParameters()[0];

        self::assertSame(['Привет', 'Hello'], HydratorEngine::hydrateValue($param, self::DATA));
    }

    public function testTopLevelArrayOfIntLosesKeys(): void
    {
        $param = (new ReflectionMethod(F\FieldArrayOfInt::class, '__construct'))->getParameters()[0];

        self::assertSame([1, 2], HydratorEngine::hydrateValue($param, ['a' => '1', 'b' => '2'], 'int'));
    }

    public function testFieldArrayLosesKeys(): void
    {
        $result = (new Hydrator(F\FieldArray::class))->hydrateObject(['x' => self::DATA]);

        self::assertSame(['Привет', 'Hello'], $result->x);
    }

    public function testFieldArrayOfIntLosesKeys(): void
    {
        $result = (new Hydrator(F\FieldArrayOfInt::class))->hydrateObject(['x' => ['a' => '1', 'b' => '2']]);

        self::assertSame([1, 2], $result->x);
    }

    public function testMixedKeepsKeys(): void
    {
        $result = (new Hydrator(F\FieldMixed::class))->hydrateObject(['x' => self::DATA]);

        self::assertSame(self::DATA, $result->x);
    }
}
