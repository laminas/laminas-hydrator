<?php

declare(strict_types=1);

namespace LaminasTest\Hydrator;

use ArrayObject;
use Laminas\Hydrator\ClassMethodsHydrator;
use LaminasTest\Hydrator\TestAsset\ArraySerializable;
use LaminasTest\Hydrator\TestAsset\ClassMethodsCamelCase;
use LaminasTest\Hydrator\TestAsset\ClassMethodsCamelCaseMissing;
use LaminasTest\Hydrator\TestAsset\ClassMethodsOptionalParameters;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use TypeError;

use function spl_object_id;

#[CoversClass(ClassMethodsHydrator::class)]
final class ClassMethodsHydratorTest extends TestCase
{
    use HydratorTestTrait;

    /** @var ClassMethodsHydrator */
    protected $hydrator;

    /**
     * {@inheritDoc}
     */
    protected function setUp(): void
    {
        $this->hydrator = new ClassMethodsHydrator();
    }

    /**
     * Verifies that extraction can happen even when a getter has parameters if those are all optional
     */
    public function testCanExtractFromMethodsWithOptionalParameters(): void
    {
        $this->assertSame(['foo' => 'bar'], $this->hydrator->extract(new ClassMethodsOptionalParameters()));
    }

    /**
     * Verifies that the hydrator can act on different instance types
     */
    public function testCanHydratedPromiscuousInstances(): void
    {
        $classMethodsCamelCase        = $this->hydrator->hydrate(
            ['fooBar' => 'baz-tab'],
            new ClassMethodsCamelCase()
        );
        $classMethodsCamelCaseMissing = $this->hydrator->hydrate(
            ['fooBar' => 'baz-tab'],
            new ClassMethodsCamelCaseMissing()
        );
        $arraySerializable            = $this->hydrator->hydrate(
            ['fooBar' => 'baz-tab'],
            new ArraySerializable()
        );

        $this->assertSame('baz-tab', $classMethodsCamelCase->getFooBar());
        $this->assertSame('baz-tab', $classMethodsCamelCaseMissing->getFooBar());
        $this->assertSame(
            [
                "foo"   => "bar",
                "bar"   => "foo",
                "blubb" => "baz",
                "quo"   => "blubb",
            ],
            $arraySerializable->getArrayCopy()
        );
    }

    /**
     * Verifies the options must be an array or Traversable
     */
    public function testSetOptionsThrowsException(): void
    {
        $this->expectException(TypeError::class);
        $this->hydrator->setOptions('invalid options');
    }

    /**
     * Verifies options can be set from a Traversable object
     */
    public function testSetOptionsFromTraversable(): void
    {
        $options = new ArrayObject([
            'underscoreSeparatedKeys' => false,
        ]);
        $this->hydrator->setOptions($options);

        $this->assertSame(false, $this->hydrator->getUnderscoreSeparatedKeys());
    }

    /**
     * Verifies a TypeError is thrown for extracting a non-object
     */
    public function testExtractNonObjectThrowsTypeError(): void
    {
        $this->expectException(TypeError::class);
        $this->expectExceptionMessage('object');
        $this->hydrator->extract('non-object');
    }

    /**
     * Verifies a TypeError is thrown for hydrating a non-object
     */
    public function testHydrateNonObjectThrowsTypeError(): void
    {
        $this->expectException(TypeError::class);
        $this->expectExceptionMessage('object');
        $this->hydrator->hydrate([], 'non-object');
    }

    public function testExtractClassWithoutAnyMethod(): void
    {
        $data = $this->hydrator->extract(
            new TestAsset\ClassWithoutAnyMethod()
        );
        self::assertSame([], $data);
    }

    public function testCanExtractFromAnonymousClassMethods(): void
    {
        $anonymous = new class extends ClassMethodsOptionalParameters {
        };
        $this->assertSame(['foo' => 'bar'], $this->hydrator->extract($anonymous));
    }

    /**
     * Verifies that the extraction cache keeps different anonymous objects apart
     */
    public function testCanExtractFromDifferentAnonymousObjects(): void
    {
        $first  = new class {
            public function getFoo(): string
            {
                return 'foo';
            }
        };
        $second = new class {
            public function getBar(): string
            {
                return 'bar';
            }
        };

        $this->assertSame(['foo' => 'foo'], $this->hydrator->extract($first));
        $this->assertSame(['bar' => 'bar'], $this->hydrator->extract($second));
        $this->assertSame(['foo' => 'foo'], $this->hydrator->extract($first));
    }

    /**
     * Verifies that an anonymous object does not get the cache entry of a destroyed object with the same ID
     */
    public function testCanExtractFromAnonymousObjectWithReusedObjectId(): void
    {
        $first   = new class {
            public function getFoo(): string
            {
                return 'foo';
            }
        };
        $firstId = spl_object_id($first);
        $this->assertSame(['foo' => 'foo'], $this->hydrator->extract($first));

        unset($first);
        $second = new class {
            public function getBar(): string
            {
                return 'bar';
            }
        };

        $this->assertSame($firstId, spl_object_id($second), 'This test requires PHP to reuse the object ID');
        $this->assertSame(['bar' => 'bar'], $this->hydrator->extract($second));
    }
}
