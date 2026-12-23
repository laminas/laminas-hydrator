<?php

declare(strict_types=1);

namespace Laminas\Hydrator\NamingStrategy;

use Laminas\Hydrator\NamingStrategy\UnderscoreNamingStrategy\CamelCaseToUnderscoreFilter;
use Laminas\Hydrator\NamingStrategy\UnderscoreNamingStrategy\UnderscoreToCamelCaseFilter;

/**
 * @final
 */
class UnderscoreNamingStrategy implements NamingStrategyInterface
{
    private static ?CamelCaseToUnderscoreFilter $camelCaseToUnderscoreFilter = null;

    private static ?UnderscoreToCamelCaseFilter $underscoreToCamelCaseFilter = null;

    /**
     * Remove underscores and capitalize letters
     */
    public function hydrate(string $name, ?array $data = null): string
    {
        return $this->getUnderscoreToCamelCaseFilter()->filter($name);
    }

    /**
     * Remove capitalized letters and prepend underscores.
     */
    public function extract(string $name, ?object $object = null): string
    {
        return $this->getCamelCaseToUnderscoreFilter()->filter($name);
    }

    private function getUnderscoreToCamelCaseFilter(): UnderscoreToCamelCaseFilter
    {
        static::$underscoreToCamelCaseFilter ??= new UnderscoreToCamelCaseFilter();

        return static::$underscoreToCamelCaseFilter;
    }

    private function getCamelCaseToUnderscoreFilter(): CamelCaseToUnderscoreFilter
    {
        static::$camelCaseToUnderscoreFilter ??= new CamelCaseToUnderscoreFilter();

        return static::$camelCaseToUnderscoreFilter;
    }
}
