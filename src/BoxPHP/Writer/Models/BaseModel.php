<?php
/**
 * BoxPHP Writer - 路由模型
 *
 * @package BoxPHP\Writer\Models
 * @author BoxPHP Contributors
 * @copyright Copyright 2026 BoxPHP By tvjojo, asterhuang, 黄波涛; 5viv.com
 * @license Apache-2.0
 */

namespace BoxPHP\Writer\Models;

use BoxPHP\Database\PdoConnection;

class BaseModel
{
    /**
     * @var \BoxPHP\Database\PdoConnection 数据库连接
     */
    public PdoConnection $db;

    /**
     * BaseModel 构造函数
     */
    public function __construct(PdoConnection $db)
    {
        $this->db = $db;
    }

    /**
     * 保存模型
     *
     * @param array $data 数据
     * @return int 插入ID
     */
    public function save(array $data): int
    {
        $table = $this->getTableName();
        $columns = array_keys($data);
        $values = array_values($data);

        $placeholders = implode(', ', array_fill(0, count($values), '?'));
        $sql = "INSERT INTO {$table} (" . implode(', ', $columns) . ") VALUES (" . $placeholders . ")";
        $this->db->execute($sql, $values);

        return (int)$this->db->lastInsertId();
    }

    /**
     * 更新模型
     *
     * @param int $id 模型ID
     * @param array $data 数据
     * @return bool 是否成功
     */
    public function update(int $id, array $data): bool
    {
        $table = $this->getTableName();
        $columns = array_keys($data);
        $values = array_values($data);

        $setClause = [];
        foreach ($columns as $key => $column) {
            $setClause[] = "{$column} = ?";
        }
        $setSql = implode(', ', $setClause);

        $sql = "UPDATE {$table} SET {$setSql} WHERE id = ?";
        $values[] = $id;

        return $this->db->execute($sql, $values);
    }

    /**
     * 删除模型
     *
     * @param int $id 模型ID
     * @return bool 是否成功
     */
    public function delete(int $id): bool
    {
        $table = $this->getTableName();
        $sql = "DELETE FROM {$table} WHERE id = ?";

        return $this->db->execute($sql, [$id]);
    }

    /**
     * 查找模型
     *
     * @param int $id 模型ID
     * @return array|null 模型数据
     */
    public function find(int $id): ?array
    {
        $table = $this->getTableName();
        $sql = "SELECT * FROM {$table} WHERE id = ?";

        $result = $this->db->fetch($sql, [$id]);
        return $result ?: null;
    }

    /**
     * 获取所有模型
     *
     * @return array 模型数据
     */
    public function all(): array
    {
        $table = $this->getTableName();
        $sql = "SELECT * FROM {$table}";

        return $this->db->fetchAll($sql);
    }

    /**
     * 获取表名
     *
     * @return string 表名
     */
    protected function getTableName(): string
    {
        $className = basename(str_replace('\\', '/', static::class));
        return strtolower(str_replace('Model', '', $className)) . 's';
    }
}
