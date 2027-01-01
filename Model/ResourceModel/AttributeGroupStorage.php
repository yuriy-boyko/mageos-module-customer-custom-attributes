<?php
/**
 * Copyright (c) Yuriy Boyko <info@yuriy-boyko.com>
 * Licensed under the Open Software License version 3.0
 */
declare(strict_types=1);

namespace MageOS\CustomerCustomAttributes\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;

/**
 * Customer groups an attribute is limited to (no rows: all groups).
 */
class AttributeGroupStorage
{
    private const TABLE = 'mageos_cca_attribute_group';

    /**
     * AttributeGroupStorage constructor.
     *
     * @param ResourceConnection $resource
     */
    public function __construct(private readonly ResourceConnection $resource)
    {
    }

    /**
     * Load the customer groups of an attribute.
     *
     * @param int $attributeId
     * @return int[]
     */
    public function load(int $attributeId): array
    {
        $connection = $this->resource->getConnection();
        return array_map('intval', $connection->fetchCol(
            $connection->select()
                ->from($this->resource->getTableName(self::TABLE), ['customer_group_id'])
                ->where('attribute_id = ?', $attributeId)
                ->order('customer_group_id ASC')
        ));
    }

    /**
     * Replace the customer groups of an attribute.
     *
     * Only the differences are written: deleting rows that are not there locks the gap in
     * the table, and two saves at the same moment would then block each other.
     *
     * @param int $attributeId
     * @param int[] $groupIds replaces the stored list; empty removes the restriction
     */
    public function save(int $attributeId, array $groupIds): void
    {
        $connection = $this->resource->getConnection();
        $table = $this->resource->getTableName(self::TABLE);
        $groupIds = array_values(array_unique(array_map('intval', $groupIds)));
        $stored = $this->load($attributeId);
        $removed = array_values(array_diff($stored, $groupIds));
        $added = array_values(array_diff($groupIds, $stored));
        if ($removed === [] && $added === []) {
            return;
        }

        $connection->beginTransaction();
        try {
            if ($removed !== []) {
                $connection->delete($table, ['attribute_id = ?' => $attributeId, 'customer_group_id IN (?)' => $removed]);
            }
            if ($added !== []) {
                // on duplicate: another save may have added the same group since the list was read
                $connection->insertOnDuplicate($table, array_map(
                    static fn (int $groupId): array => ['attribute_id' => $attributeId, 'customer_group_id' => $groupId],
                    $added
                ), ['customer_group_id']);
            }
            $connection->commit();
        } catch (\Throwable $e) {
            $connection->rollBack();
            throw $e;
        }
    }
}
