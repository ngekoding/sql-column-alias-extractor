<?php

if (!class_exists(\PHPUnit\Framework\TestCase::class) && class_exists(\PHPUnit_Framework_TestCase::class)) {
    class_alias(\PHPUnit_Framework_TestCase::class, \PHPUnit\Framework\TestCase::class);
}

use PHPUnit\Framework\TestCase;
use Ngekoding\SqlColumnAliasExtractor\SqlColumnAliasExtractor;

class SqlColumnAliasExtractorTest extends TestCase
{
    public function testSimpleSelect()
    {
        $sql = "SELECT `id`, `name` FROM users";

        $aliases = SqlColumnAliasExtractor::extract($sql);

        $this->assertEquals([
            'id' => 'id',
            'name' => 'name',
        ], $aliases);
    }

    public function testAliasSelect()
    {
        $sql = "SELECT `u`.`id`, `u`.`name` AS username, CASE WHEN 1 THEN 1 END AS case FROM users u";

        $aliases = SqlColumnAliasExtractor::extract($sql);

        $this->assertEquals([
            'id' => 'u.id',
            'username' => 'u.name',
            'case' => 'CASE WHEN 1 THEN 1 END'
        ], $aliases);
    }

    public function testSimpleWildcardSelect()
    {
        $sql = "SELECT * FROM users";

        $resolver = function ($tableName) {
            // Fake resolver: returns "id", "name" and "email" when table name "users"
            if ($tableName === 'users') {
                return ['id', 'name', 'email'];
            }
            return [];
        };

        $aliases = SqlColumnAliasExtractor::extract($sql, $resolver);

        $this->assertEquals([
            'id' => 'users.id',
            'name' => 'users.name',
            'email' => 'users.email',
        ], $aliases);
    }

    public function testWildcardSelect()
    {
        $sql = "SELECT u.*, c.name company_name FROM users u JOIN companies c ON c.user_id=u.id";

        $resolver = function ($tableName) {
            // Fake resolver: returns "id", "name" and "email" when table name "users"
            if ($tableName === 'users') {
                return ['id', 'name', 'email'];
            }
            return [];
        };

        $aliases = SqlColumnAliasExtractor::extract($sql, $resolver);

        $this->assertEquals([
            'id' => 'u.id',
            'name' => 'u.name',
            'email' => 'u.email',
            'company_name' => 'c.name'
        ], $aliases);
    }

    public function testExpressionAlias()
    {
        $sql = "SELECT COUNT(id) AS total FROM users";

        $aliases = SqlColumnAliasExtractor::extract($sql);

        $this->assertEquals([
            'total' => 'COUNT(id)',
        ], $aliases);
    }
}
