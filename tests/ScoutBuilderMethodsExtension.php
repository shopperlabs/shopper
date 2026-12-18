<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Database\Eloquent\Builder;
use Larastan\Larastan\Reflection\AnnotationScopeMethodParameterReflection;
use Larastan\Larastan\Reflection\EloquentBuilderMethodReflection;
use Laravel\Scout\Searchable;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\MethodReflection;
use PHPStan\Reflection\MethodsClassReflectionExtension;
use PHPStan\Reflection\PassedByReference;
use PHPStan\Type\IntegerType;
use PHPStan\Type\NullType;
use PHPStan\Type\TypeCombinator;
use PHPStan\Type\VoidType;

final class ScoutBuilderMethodsExtension implements MethodsClassReflectionExtension
{
    public function hasMethod(ClassReflection $classReflection, string $methodName): bool
    {
        if (! $classReflection->is(Builder::class) || ! in_array($methodName, ['searchable', 'unsearchable'], true)) {
            return false;
        }

        $models = $classReflection->getActiveTemplateTypeMap()->getType('TModel')?->getObjectClassReflections() ?? [];

        if ($models === []) {
            return false;
        }

        foreach ($models as $model) {
            if (! isset($model->getTraits(true)[Searchable::class])) {
                return false;
            }
        }

        return true;
    }

    public function getMethod(ClassReflection $classReflection, string $methodName): MethodReflection
    {
        return new EloquentBuilderMethodReflection(
            $methodName,
            $classReflection,
            [new AnnotationScopeMethodParameterReflection(
                'chunk',
                TypeCombinator::addNull(new IntegerType),
                PassedByReference::createNo(),
                true,
                false,
                new NullType,
            )],
            new VoidType,
        );
    }
}
