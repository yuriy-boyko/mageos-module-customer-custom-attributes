<?php
/**
 * Copyright (c) Yuriy Boyko <info@yuriy-boyko.com>
 * Licensed under the Open Software License version 3.0
 */
declare(strict_types=1);

namespace MageOS\CustomerCustomAttributes\Test\Integration;

use MageOS\CustomerCustomAttributes\Model\ResourceModel\AttributeGroupStorage;
use MageOS\CustomerCustomAttributes\Model\ResourceModel\RelationStorage;
use MageOS\CustomerCustomAttributes\Test\Integration\Fixture\CustomAttribute as AttributeFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\ObjectManagerInterface;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * Customer groups of an attribute and rules of a relation in the real tables: what is read back after every kind of change, and that an
 * unchanged rule keeps its row.
 */
#[DbIsolation(true)]
class StorageTest extends TestCase
{
    private const PARENT = ['entity' => 'customer', 'code' => 'it_parent', 'label' => 'Parent', 'forms' => ['customer_account_edit']];
    private const FIRST = ['entity' => 'customer', 'code' => 'it_first', 'label' => 'First', 'forms' => ['customer_account_edit']];
    private const SECOND = ['entity' => 'customer', 'code' => 'it_second', 'label' => 'Second', 'forms' => ['customer_account_edit']];

    /** @var ObjectManagerInterface */
    private ObjectManagerInterface $objectManager;

    protected function setUp(): void
    {
        $this->objectManager = Bootstrap::getObjectManager();
    }

    #[DataFixture(AttributeFixture::class, self::PARENT, as: 'parent')]
    public function testCustomerGroupsAreReplaced(): void
    {
        $storage = $this->objectManager->create(AttributeGroupStorage::class);
        $id = $this->attributeId('parent');

        foreach ([[1, 2], [2, 3], [3, 2], [0], [], []] as $groups) {
            $storage->save($id, $groups);
            sort($groups);
            self::assertSame($groups, $storage->load($id));
        }
    }

    #[DataFixture(AttributeFixture::class, self::PARENT, as: 'parent')]
    #[DataFixture(AttributeFixture::class, self::FIRST, as: 'first')]
    #[DataFixture(AttributeFixture::class, self::SECOND, as: 'second')]
    public function testRulesKeepTheirOrderAndUnchangedOnesTheirRow(): void
    {
        $storage = $this->objectManager->create(RelationStorage::class);
        $ids = ['it_parent' => $this->attributeId('parent'), 'it_first' => $this->attributeId('first'), 'it_second' => $this->attributeId('second')];
        $a = ['parent' => 'it_parent', 'option' => '1', 'dependent' => 'it_first'];
        $b = ['parent' => 'it_parent', 'option' => '2', 'dependent' => 'it_first'];
        $c = ['parent' => 'it_parent', 'option' => '2', 'dependent' => 'it_second'];

        $relation = $storage->save(null, 'Rules', 'customer', [$a, $b], $ids);
        $rows = $this->detailIds($relation);
        $storage->save($relation, 'Renamed', 'customer', [$a, $b], $ids);
        self::assertSame($rows, $this->detailIds($relation), 'an unchanged save writes no rule');
        self::assertSame('Renamed', $storage->load($relation)['name'] ?? null);

        foreach ([[$a, $b, $c], [$a, $c], [$c, $a], [$b, $c, $a], []] as $rules) {
            $storage->save($relation, 'Renamed', 'customer', $rules, $ids);
            self::assertSame($rules, $storage->loadRules($relation));
        }
    }

    private function attributeId(string $fixture): int
    {
        return (int) DataFixtureStorageManager::getStorage()->get($fixture)->getId();
    }

    /**
     * @return string[]
     */
    private function detailIds(int $relationId): array
    {
        $resource = $this->objectManager->get(ResourceConnection::class);
        $connection = $resource->getConnection();
        return $connection->fetchCol(
            $connection->select()->from($resource->getTableName('mageos_cca_relation_detail'), ['detail_id'])
                ->where('relation_id = ?', $relationId)->order('detail_id ASC')
        );
    }
}
