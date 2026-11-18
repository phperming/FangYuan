<?php
namespace api\service;


use PDO;

/**
 * DB 方法
 * Class Db
 * @package api\service
 */
class Db
{


    /**
     * 查询一条记录
     * @param PDO $PDO
     * @param $SQL
     * @return mixed
     */
    public static function find($PDO, $SQL)
    {
        return $PDO->query($SQL)->fetch(PDO::FETCH_ASSOC);
    }


    /**
     * 查询多条记录
     * @param PDO $PDO
     * @param $SQL
     * @return array
     */
    public static function findAll($PDO, $SQL)
    {
        return $PDO->query($SQL)->fetchAll(PDO::FETCH_ASSOC);
    }


    /**
     * 执行一条SQL
     * @param PDO $PDO
     * @param string $SQL
     * @return int
     */
    public static function exec($PDO, string $SQL)
    {
        return $PDO->exec($SQL);
    }


    /**
     * 返回最后插入行的ID或序列值
     * @param PDO $PDO
     * @param string $SQl
     * @return int|string
     */
    public static function lastInsertId($PDO, string $SQl)
    {
        $insertId = 0;
        $rs = self::exec($PDO, $SQl);
        if ($rs) {
            $insertId = $PDO->lastInsertId();
        }

        return $insertId;
    }


    /**
     * 得到某个列的数组
     * @param PDO $PDO
     * @param string $SQL
     * @param string $key 索引
     * @return array
     */
    public static function column($PDO, string $SQL, string $key)
    {
        $data = self::findAll($PDO, $SQL);
        // 组装数据
        $returnData = [];
        foreach ($data as $item) {
            $keyValue = $item[$key];
            $returnData[$keyValue] = $item;
        }

        return $returnData;
    }


    /**
     * 得到某个字段的值
     * @param PDO $PDO
     * @param string $SQL
     * @param string $field 字段名
     * @return mixed|string
     */
    public static function value($PDO, string $SQL, string $field)
    {
        $data = self::find($PDO, $SQL);
        $value = $data[$field] ?? '';

        return $value;
    }


    /**
     * 聚合查询，如 SUM 等
     * @param PDO $PDO
     * @param string $SQL
     * @param string $field
     * @return int|mixed
     */
    public static function aggregate($PDO, string $SQL, string $field)
    {
        $data = self::find($PDO, $SQL);
        $value = $data[$field] ?? 0;

        return $value;
    }


}