<?php

namespace app\controller\business;

use support\Request;
use app\service\BizCustomerPackageService;
use app\service\PermissionService;
use app\common\AjaxResult;
use app\common\TableDataInfo;
use app\common\ExcelUtil;

/**
 * 客户套餐控制器
 *
 * 负责客户已购套餐的查询，包括套餐列表、套餐详情、
 * 按客户ID查询其名下所有套餐（含使用状态筛选）
 */
class BizCustomerPackageController
{
    // 分页查询客户套餐列表，支持按客户、状态等条件筛选
    public function list(Request $request)
    {
        $service = new BizCustomerPackageService();
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        $result = $service->selectPackageList($params);
        return TableDataInfo::result($result->items(), $result->total());
    }

    // 根据套餐ID获取套餐详情
    public function getInfo(Request $request)
    {
        // 套餐详情为公共数据，查询不设权限（列表 list 走服务人口径、byCustomer 为选卡公共数据）
        $parts = explode('/', $request->path());
        $packageId = intval(end($parts));
        $service = new BizCustomerPackageService();
        $package = $service->selectPackageById($packageId);
        if (!$package) return AjaxResult::error('套餐不存在');
        return AjaxResult::success($package);
    }

    // 根据客户ID查询其名下所有套餐，可按状态筛选（0=未使用 1=使用中 2=已用完）
    public function getByCustomer(Request $request)
    {
        $customerId = $request->input('customerId');
        $allParams = $request->all();
        $status = (isset($allParams['status']) && $allParams['status'] !== '') ? $allParams['status'] : null;
        $params = ['login_user' => $request->loginUser];
        $service = new BizCustomerPackageService();
        $result = $service->selectPackagesByCustomer($customerId, $status, $params);
        return AjaxResult::success($result);
    }

    // 客户卡管理：品项粒度（客户卡项与卡余）分页列表
    public function customerCardList(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:customerCard:list')) return AjaxResult::error('没有权限');
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        $result = (new BizCustomerPackageService())->selectCustomerCardList($params);
        return TableDataInfo::result($result->items(), $result->total());
    }

    // 客户卡导出（查账/对接），单次上限 5000 条
    public function customerCardExport(Request $request)
    {
        if (PermissionService::lacksPermi($request->loginUser, 'business:customerCard:export')) return AjaxResult::error('没有权限');
        $params = convert_to_snake_case($request->all());
        $params['login_user'] = $request->loginUser;
        $service = new BizCustomerPackageService();
        $maxExport = 5000;
        $params['page_num'] = 1;
        $params['page_size'] = 1;
        if ($service->selectCustomerCardList($params)->total() > $maxExport) {
            return AjaxResult::error('导出数据量过大，请缩小筛选范围后重试（单次最多导出 ' . $maxExport . ' 条）');
        }
        // 覆盖前端带入的分页参数，循环分页取全量，避免导出截断
        $list = [];
        $pageNum = 1;
        while (true) {
            $params['page_num'] = $pageNum;
            $params['page_size'] = 1000;
            $result = $service->selectCustomerCardList($params);
            $items = $result->items();
            if (empty($items)) break;
            foreach ($items as $item) {
                $list[] = $item;
            }
            if (count($list) >= $result->total()) break;
            $pageNum++;
        }
        $excelUtil = new ExcelUtil();
        $excelUtil->setFields($this->getCustomerCardExportFields());
        $rows = [];
        foreach ($list as $item) {
            $rows[] = method_exists($item, 'toArray') ? $item->toArray() : (array)$item;
        }
        return $excelUtil->exportExcel($rows, '客户卡数据');
    }

    // 客户卡导出字段定义：套餐维度 + 卡项（品项）维度与卡余
    private function getCustomerCardExportFields(): array
    {
        return [
            'package_no' => ['name' => '套餐编号', 'sort' => 1],
            'customer_name' => ['name' => '客户姓名', 'sort' => 2],
            'enterprise_name' => ['name' => '企业名称', 'sort' => 3],
            'store_name' => ['name' => '门店名称', 'sort' => 4],
            'package_name' => ['name' => '套餐名称', 'sort' => 5],
            'card_item_name' => ['name' => '卡项名称', 'sort' => 6],
            'service_type' => ['name' => '服务类别', 'readConverterExp' => '1=门店操作,2=驻店操作', 'sort' => 7],
            'product_name' => ['name' => '品项名称', 'sort' => 8],
            'unit_price' => ['name' => '单次价', 'sort' => 9],
            'total_quantity' => ['name' => '总次数', 'sort' => 10],
            'used_quantity' => ['name' => '已用次数', 'sort' => 11],
            'remaining_quantity' => ['name' => '剩余次数', 'sort' => 12],
            'deal_price' => ['name' => '成交价', 'sort' => 13],
            'paid_amount' => ['name' => '实付', 'sort' => 14],
            'cash_amount' => ['name' => '现金', 'sort' => 15],
            'card_amount' => ['name' => '消卡', 'sort' => 16],
            'owed_amount' => ['name' => '欠款', 'sort' => 17],
            'gift_amount' => ['name' => '赠送', 'sort' => 18],
            'consumed_amount' => ['name' => '消耗', 'sort' => 19],
            'status' => ['name' => '套餐状态', 'readConverterExp' => '0=未使用,1=使用中,2=已用完', 'sort' => 20],
            'expire_date' => ['name' => '到期日期', 'sort' => 21],
            'create_time' => ['name' => '购买时间', 'sort' => 22],
        ];
    }
}
