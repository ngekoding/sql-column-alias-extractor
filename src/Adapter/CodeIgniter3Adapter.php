<?php

namespace Ngekoding\SqlColumnAliasExtractor\Adapter;

use Ngekoding\SqlColumnAliasExtractor\SqlColumnAliasExtractor;

class CodeIgniter3Adapter
{
    /**
     * Extract column aliases using CodeIgniter 3 query builder.
     *
     * @param object $queryBuilder CodeIgniter 3 query builder instance.
     *
     * @return array<string,string>
     */
    public static function extract($queryBuilder)
    {
        $compiledSelect = $queryBuilder->get_compiled_select('', false);

        return SqlColumnAliasExtractor::extract($compiledSelect, function ($tableName) use ($queryBuilder) {
            return $queryBuilder->list_fields($tableName);
        });
    }
}
