<?php

namespace Ngekoding\SqlColumnAliasExtractor\Adapter;

use Ngekoding\SqlColumnAliasExtractor\SqlColumnAliasExtractor;

class CodeIgniter4Adapter
{
    /**
     * Extract column aliases using CodeIgniter 4 query builder.
     *
     * @param object $queryBuilder CodeIgniter 4 query builder instance.
     *
     * @return array<string,string>
     */
    public static function extract($queryBuilder)
    {
        $compiledSelect = $queryBuilder->getCompiledSelect(false);

        return SqlColumnAliasExtractor::extract($compiledSelect, function ($tableName) use ($queryBuilder) {
            return $queryBuilder->getFieldNames($tableName);
        });
    }
}
