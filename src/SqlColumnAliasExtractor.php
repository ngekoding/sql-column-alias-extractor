<?php

namespace Ngekoding\SqlColumnAliasExtractor;

use PHPSQLParser\PHPSQLParser;

class SqlColumnAliasExtractor
{
    /**
     * Extract column aliases from a SQL SELECT statement.
     *
     * @param string        $sql                    Compiled SQL SELECT query.
     * @param callable|null $wildcardFieldResolver  Optional callable for expanding "table.*" into real columns.
     *                                              Signature: function(string $tableName): array
     * 
     * @return array<string,string>                 Mapping of alias => original expression.
     */
    public static function extract($sql, $wildcardFieldResolver = null)
    {
        $parser = new PHPSQLParser();
        $parsed = $parser->parse($sql);

        $tableAliases = [];
        foreach ($parsed['FROM'] as $from) {
            if ($from['expr_type'] === 'table') {
                $name = $from['no_quotes']['parts'][0];
                $alias = isset($from['alias']['name'])
                    ? $from['alias']['no_quotes']['parts'][0]
                    : $name;

                $tableAliases[$alias] = $name;
            }
        }

        $columnAliases = [];
        foreach ($parsed['SELECT'] as $select) {
            $exprType = $select['expr_type'];
            $baseExpr = $select['base_expr'];

            if (isset($select['alias']['name'])) {
                $alias = $select['alias']['no_quotes']['parts'][0];

                if ($exprType === 'colref') {
                    $key = implode('.', $select['no_quotes']['parts']);
                } elseif ($exprType === 'expression') {
                    $key = trim(str_replace($select['alias']['base_expr'], '', $baseExpr));
                } elseif (strpos($exprType, 'function') !== false) {
                    $parts = [];
                    foreach ($select['sub_tree'] as $part) {
                        $parts[] = $part['base_expr'];
                    }
                    $key =  $baseExpr . '(' . implode(', ', $parts) . ')';
                }
                $columnAliases[$alias] = $key;
            } elseif ($exprType === 'colref') {
                if (strpos($baseExpr, '*') !== false && $wildcardFieldResolver !== null) {
                    if (strpos($baseExpr, '.') !== false) {
                        $tableAlias = $select['no_quotes']['parts'][0];
                    } else {
                        $tableAlias = array_key_first($tableAliases);
                    }

                    $tableName = $tableAliases[$tableAlias];
                    $fields = call_user_func($wildcardFieldResolver, $tableName);
                    foreach ($fields as $field) {
                        $key = "{$tableAlias}.{$field}";
                        $columnAliases[$field] = $key;
                    } 
                } elseif (strpos($baseExpr, '.') !== false) {
                    $field = $select['no_quotes']['parts'][1];
                    $key = implode('.', $select['no_quotes']['parts']);
                    $columnAliases[$field] = $key;
                } else {
                    $field = $select['no_quotes']['parts'][0];
                    $columnAliases[$field] = $field;
                }
            }
        }

        return $columnAliases;
    }
}
