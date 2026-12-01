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
 * Список (["a"]) на месте объекта.
 *
 * TODO: решить, что с этим делать. В PHP список и словарь — оба array, поэтому список превращается в объект
 *       с полями "0", "1", ... Если у DTO все поля необязательные — молча получается пустой DTO, если есть
 *       обязательные — ошибка «поле отсутствует», а не «ожидался объект». Вариант: отвергать непустые
 *       списки через array_is_list(). Тест фиксирует текущее поведение.
 */
#[CoversClass(HydratorEngine::class)]
final class ListInsteadOfObjectTest extends TestCase
{
    public function testTopLevelListBecomesEmptyOptionalDto(): void
    {
        $param = (new ReflectionMethod(F\FieldOptionalDto::class, '__construct'))->getParameters()[0];

        self::assertEquals(new F\MatrixOptionalDto(), HydratorEngine::hydrateValue($param, ['a']));
    }

    public function testFieldListBecomesEmptyOptionalDto(): void
    {
        $result = (new Hydrator(F\FieldOptionalDto::class))->hydrateObject(['x' => ['a']]);

        self::assertEquals(new F\MatrixOptionalDto(), $result->x);
    }

    public function testArrayItemListBecomesEmptyOptionalDto(): void
    {
        $result = (new Hydrator(F\ItemOptionalDto::class))->hydrateObject(['x' => [['a']]]);

        self::assertEquals([new F\MatrixOptionalDto()], $result->x);
    }
}
