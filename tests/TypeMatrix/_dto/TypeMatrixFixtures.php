<?php
declare(strict_types=1);

namespace EntelisTeam\Lbaf\Hydrator\Tests\TypeMatrix\_dto;

use EntelisTeam\Lbaf\Hydrator\Attribute\ArrayTypeOf;

enum MatrixStringEnum: string { case A = 'a'; }
enum MatrixIntEnum: int { case One = 1; }
enum MatrixUnitEnum { case A; }

class MatrixDto
{
    public function __construct(public string $name) {}
}

class MatrixOptionalDto
{
    public ?string $name = null;
}

// Поле DTO заданного типа. Конструктор используется и для проверки верхнего уровня (параметр метода).
class FieldInt { public function __construct(public int $x) {} }
class FieldFloat { public function __construct(public float $x) {} }
class FieldString { public function __construct(public string $x) {} }
class FieldBool { public function __construct(public bool $x) {} }
class FieldStringEnum { public function __construct(public MatrixStringEnum $x) {} }
class FieldIntEnum { public function __construct(public MatrixIntEnum $x) {} }
class FieldUnitEnum { public function __construct(public MatrixUnitEnum $x) {} }
class FieldDto { public function __construct(public MatrixDto $x) {} }
class FieldOptionalDto { public function __construct(public MatrixOptionalDto $x) {} }
class FieldArray { public function __construct(public array $x) {} }
class FieldArrayOfInt { public function __construct(#[ArrayTypeOf('int')] public array $x) {} }
class FieldArrayOfDto { public function __construct(#[ArrayTypeOf(MatrixDto::class)] public array $x) {} }
class FieldMixed { public function __construct(public mixed $x) {} }

// Элемент массива заданного типа
class ItemInt { #[ArrayTypeOf('int')] public array $x; }
class ItemFloat { #[ArrayTypeOf('float')] public array $x; }
class ItemString { #[ArrayTypeOf('string')] public array $x; }
class ItemBool { #[ArrayTypeOf('bool')] public array $x; }
class ItemStringEnum { #[ArrayTypeOf(MatrixStringEnum::class)] public array $x; }
class ItemIntEnum { #[ArrayTypeOf(MatrixIntEnum::class)] public array $x; }
class ItemUnitEnum { #[ArrayTypeOf(MatrixUnitEnum::class)] public array $x; }
class ItemDto { #[ArrayTypeOf(MatrixDto::class)] public array $x; }
class ItemOptionalDto { #[ArrayTypeOf(MatrixOptionalDto::class)] public array $x; }
class ItemMixed { #[ArrayTypeOf('mixed')] public array $x; }
