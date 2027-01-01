<?php
/**
 * Copyright (c) Yuriy Boyko <info@yuriy-boyko.com>
 * Licensed under the Open Software License version 3.0
 */
declare(strict_types=1);

namespace MageOS\CustomerCustomAttributes\Test\Magento\Model\ResourceModel;

use MageOS\CustomerCustomAttributes\Model\ResourceModel\AttributeGroupStorage;
use MageOS\CustomerCustomAttributes\Model\ResourceModel\RelationStorage;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\Pdo\Mysql;
use Magento\Framework\DB\Select;
use PHPUnit\Framework\TestCase;

/**
 * The customer groups of an attribute and the rules of a relation are saved as differences: no row is written that is there already, and
 * nothing is deleted that is not there.
 */
class StorageWritesTest extends TestCase
{
    private const IDS = ['size' => 10, 'note' => 11, 'gift' => 12];

    /** @var list<array{0:string,1:mixed}> the writes, in order */
    private array $writes = [];

    /**
     * @param list<mixed> $stored what the database has
     */
    private function resource(array $stored): ResourceConnection
    {
        $this->writes = [];
        $select = $this->createStub(Select::class);
        foreach (['from', 'where', 'order'] as $method) {
            $select->method($method)->willReturnSelf();
        }
        $connection = $this->createStub(Mysql::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchCol')->willReturn($stored);
        $connection->method('fetchAll')->willReturn($stored);
        $connection->method('delete')->willReturnCallback(function (string $table, array $where): int {
            $this->writes[] = ['delete', $where];
            return 1;
        });
        $connection->method('insert')->willReturnCallback(function (string $table, array $row): int {
            $this->writes[] = ['insert', $row];
            return 1;
        });
        $connection->method('insertOnDuplicate')->willReturnCallback(function (string $table, array $rows): int {
            $this->writes[] = ['insert', array_column($rows, 'customer_group_id')];
            return count($rows);
        });
        $resource = $this->createStub(ResourceConnection::class);
        $resource->method('getConnection')->willReturn($connection);
        $resource->method('getTableName')->willReturnArgument(0);
        return $resource;
    }

    public function testOnlyChangedCustomerGroupsAreWritten(): void
    {
        $save = function (array $stored, array $new): array {
            (new AttributeGroupStorage($this->resource($stored)))->save(7, $new);
            return $this->writes;
        };
        $delete = static fn (int ...$ids): array => ['delete', ['attribute_id = ?' => 7, 'customer_group_id IN (?)' => $ids]];

        self::assertSame([], $save([], []), 'no restriction before and after');
        self::assertSame([], $save(['1', '2'], ['2', '1', '1']), 'the same groups in another order');
        self::assertSame([['insert', [0, 3]]], $save([], ['0', '3']), 'group 0 (not logged in) is a group');
        self::assertSame([$delete(1), ['insert', [3]]], $save(['1', '2'], ['2', '3']));
        self::assertSame([$delete(1, 2)], $save(['1', '2'], []), 'the restriction is removed');
    }

    public function testOnlyTheRulesFromTheFirstDifferenceOnAreWritten(): void
    {
        $a = ['parent' => 'size', 'option' => '1', 'dependent' => 'note'];
        $b = ['parent' => 'size', 'option' => '2', 'dependent' => 'note'];
        $c = ['parent' => 'size', 'option' => '2', 'dependent' => 'gift'];

        self::assertSame([], $this->saveRules([$a, $b], [$a, $b]), 'unchanged');
        self::assertSame([['insert', $this->row($c)]], $this->saveRules([$a, $b], [$a, $b, $c]), 'one added');
        self::assertSame([['delete', ['detail_id IN (?)' => [101]]]], $this->saveRules([$a, $b], [$a]), 'the last one removed');
        self::assertSame(
            [['delete', ['detail_id IN (?)' => [100, 101]]], ['insert', $this->row($c)], ['insert', $this->row($b)]],
            $this->saveRules([$a, $b], [$c, $b]),
            'the first one changed: the order of the rules stays as posted'
        );
        self::assertSame([['delete', ['detail_id IN (?)' => [100, 101]]]], $this->saveRules([$a, $b], []), 'all removed');
    }

    public function testANewRelationWritesAllRules(): void
    {
        $rule = ['parent' => 'size', 'option' => '1', 'dependent' => 'note'];
        (new RelationStorage($this->resource([])))->save(null, 'Name', 'customer', [$rule], self::IDS);

        self::assertSame(['insert', ['name' => 'Name', 'entity_type' => 'customer']], $this->writes[0]);
        self::assertCount(2, $this->writes);
    }

    /**
     * @param list<array{parent:string,option:string,dependent:string}> $stored
     * @param list<array{parent:string,option:string,dependent:string}> $new
     * @return list<array{0:string,1:mixed}>
     */
    private function saveRules(array $stored, array $new): array
    {
        $rows = [];
        foreach ($stored as $index => $rule) {
            $row = $this->row($rule);
            // the database gives strings
            $rows[] = ['detail_id' => (string) (100 + $index)] + array_map('strval', $row);
        }
        (new RelationStorage($this->resource($rows)))->save(5, 'Name', 'customer', $new, self::IDS);
        return $this->writes;
    }

    /**
     * @param array{parent:string,option:string,dependent:string} $rule
     * @return array<string,int|string>
     */
    private function row(array $rule): array
    {
        return [
            'relation_id' => 5,
            'parent_attribute_id' => self::IDS[$rule['parent']],
            'option_value' => $rule['option'],
            'dependent_attribute_id' => self::IDS[$rule['dependent']],
        ];
    }
}
