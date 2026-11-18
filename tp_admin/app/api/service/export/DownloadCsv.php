<?php

namespace app\api\service\export;

/**
 * 导出数据到CSV(可支持大量数据)
 * Class DownloadCsv
 */
Class DownloadCsv
{


    /**
     * 实例化DownloadCsv类的时候初始化的句柄
     * @param $fp
     */
    private $fp = null;

    /**
     * 初始化类，打开php的输出流
     */
    public function __construct()
    {
        $this->fp = fopen('php://output', 'a');
    }

    /**
     * 设置浏览器输出流
     * @param string $file 设置输出文件的名称
     * @return void
     */
    public function setHeader($file)
    {
        set_time_limit(0);
        $csvFileName = rtrim($file, '.') . '.csv';
        header('Content-Description: File Transfer');
        header('Content-Type:text/csv');
        header('Content-Disposition: attachment; filename="' . $csvFileName . '"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header("Content-Transfer-Encoding: binary");
    }

    /**
     * 设置表格的头部信息
     */
    public function setTitle($title)
    {
        $this->setColumn($title);
        unset($title);
    }

    /**
     * 设置表格信息
     * @param array $columns
     * @return void
     */
    public function setColumn($columns)
    {
        mb_convert_variables('GBK', 'UTF-8', $columns);
        fputcsv($this->fp, $columns);
    }

    /**
     * 将数据写入到csv的缓冲区
     * @param array $data 一维或者二维数组
     * @return void
     */
    public function dataToCsv($data)
    {
        if (count($data) == count($data, 1)) {
            $this->setColumn($data);
        } else {
            foreach ($data as $v) {
                $this->setColumn($v);
            }
        }
        unset($data);
    }

    /**
     * 将浏览器中的缓冲区冲刷到浏览器
     * @return void
     */
    public function csvFlush()
    {
        ob_flush();
        flush();
    }

    /**
     * 数据处理写入完成，关闭句柄
     */
    public function closeHandle()
    {
        fclose($this->fp);
    }

    /**
     * 因为没有exit CSV文件会将页面Html代码也写入，为了
     * 保证没有Html代码，所以添加exit
     */
    public function notHtml()
    {
        exit(0);
    }
}
