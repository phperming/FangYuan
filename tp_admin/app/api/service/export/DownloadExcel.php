<?php

namespace app\api\service\export;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * 导出数据到excel
 */
Class DownloadExcel
{


    /**
     * 数据导出
     * @param array $title 标题
     * @param array $data 内容
     * @param string $fileName 文件名称
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     */
    public function export($title = [], $data = [], $fileName = 'export.xlsx')
    {
        // Create new Spreadsheet object
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        // 设置默认宽度
        $sheet->getDefaultColumnDimension()->setWidth(25);

        // 方法一，使用 setCellValueByColumnAndRow
        // 表头
        // 设置单元格内容
        foreach ($title as $key => $value) {
            // 单元格内容写入
            $sheet->setCellValueByColumnAndRow($key + 1, 1, $value);
        }
        $row = 2; // 从第二行开始
        foreach ($data as $item) {
            $column = 1;
            foreach ($item as $v) {
                if (is_string($v)) {
                    // 单元格内容写入并且设置格式为string类型
                    $sheet->setCellValueExplicitByColumnAndRow($column, $row, $v, DataType::TYPE_STRING);
                } else {
                    // 单元格内容写入并且默认格式
                    $sheet->setCellValueByColumnAndRow($column, $row, $v);
                }
                $column++;
            }
            $row++;
        }

        // Redirect output to a client’s web browser (Xlsx)
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename=' . $fileName);
        header('Cache-Control: max-age=0');
        // If you're serving to IE 9, then the following may be needed
        header('Cache-Control: max-age=1');

        // If you're serving to IE over SSL, then the following may be needed
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT'); // Date in the past
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT'); // always modified
        header('Cache-Control: cache, must-revalidate'); // HTTP/1.1
        header('Pragma: public'); // HTTP/1.0

        $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
        // 关闭公式计算预处理
        $writer->setPreCalculateFormulas(false);
        $writer->save('php://output');
        exit;
    }


    /**
     * 数据保存
     * @param array $title 标题
     * @param array $data 内容
     * @param string $save_url 保存文件路径，相对路径
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     */
    public function save($title = [], $data = [], $save_url = '')
    {
        // Create new Spreadsheet object
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        // 设置默认宽度
        $sheet->getDefaultColumnDimension()->setWidth(25);

        // 方法一，使用 setCellValueByColumnAndRow
        // 表头
        // 设置单元格内容
        foreach ($title as $key => $value) {
            // 单元格内容写入
            $sheet->setCellValueByColumnAndRow($key + 1, 1, $value);
        }
        $row = 2; // 从第二行开始
        foreach ($data as $item) {
            $column = 1;
            foreach ($item as $v) {
                if (is_string($v)) {
                    // 单元格内容写入并且设置格式为string类型
                    $sheet->setCellValueExplicitByColumnAndRow($column, $row, $v, DataType::TYPE_STRING);
                } else {
                    // 单元格内容写入并且默认格式
                    $sheet->setCellValueByColumnAndRow($column, $row, $v);
                }
                $column++;
            }
            $row++;
        }

        $save_url = root_path('public') . $save_url;

        // Save
        $writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
        $writer->save($save_url);
    }


}
