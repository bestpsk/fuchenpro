<template>
  <view class="detail-container">
    <!-- 欠款警告 + 三快捷按钮（订单备货草稿） -->
    <view v-if="!prepareInfo.planId && Number(prepareInfo.totalDebtAmount) > 0" class="debt-warning">
      <view class="debt-warning-header">
        <u-icon name="error-circle-fill" size="16" color="#FF7D00"></u-icon>
        <text class="debt-warning-text">未结清欠款合计 ¥{{ prepareInfo.totalDebtAmount }}，涉及货品约 {{ prepareInfo.debtAffectQuantity || 0 }} 支，请确认实际发货数量</text>
      </view>
      <view v-if="canDebtAdjust" class="debt-action-btns">
        <view class="debt-btn" @click="handleDebtAdjust('ratio')">
          <u-icon name="cut" size="13" color="#FF7D00"></u-icon>
          <text>按欠款比例扣减</text>
        </view>
        <view class="debt-btn" @click="handleDebtAdjust('no_ship')">
          <u-icon name="close-circle" size="13" color="#F53F3F"></u-icon>
          <text>欠款订单整单不发</text>
        </view>
        <view class="debt-btn" @click="openShipAllPopup">
          <u-icon name="push" size="13" color="#00B42A"></u-icon>
          <text>忽略全部照发</text>
        </view>
      </view>
    </view>

    <view class="prepare-info">
      <view class="info-header">
        <text class="prepare-no">{{ prepareInfo.prepareNo || '-' }}</text>
        <view class="header-tags">
          <view class="status-tag" :class="getStatusClass(prepareInfo.status)">
            {{ getStatusName(prepareInfo.status) }}
          </view>
          <view v-if="prepareInfo.planId" class="status-tag status-plan">方案备货</view>
          <view v-if="String(prepareInfo.auditStatus) !== '0'" class="status-tag" :class="getAuditStatusClass(prepareInfo.auditStatus)">
            {{ getAuditStatusName(prepareInfo.auditStatus) }}
          </view>
        </view>
      </view>

      <view class="info-body">
        <view class="info-row">
          <u-icon name="home" size="20" color="#86909C" />
          <text class="label">企业</text>
          <text class="value">{{ prepareInfo.enterpriseName || '-' }}</text>
        </view>
        <view class="info-row">
          <u-icon name="map" size="20" color="#86909C" />
          <text class="label">门店</text>
          <text class="value">{{ prepareInfo.storeName || '-' }}</text>
        </view>
        <view class="info-row">
          <u-icon name="list" size="20" color="#86909C" />
          <text class="label">货品种类</text>
          <text class="value highlight">{{ prepareInfo.productCount || 0 }}种</text>
        </view>
        <view class="info-row">
          <u-icon name="rmb-circle" size="20" color="#86909C" />
          <text class="label">总金额</text>
          <text class="value amount">¥{{ prepareInfo.totalAmount || '0.00' }}</text>
        </view>
        <view class="info-row">
          <u-icon name="checkmark-circle" size="20" color="#86909C" />
          <text class="label">已出库</text>
          <text class="value shipped">{{ prepareInfo.shippedQuantity || 0 }}（拆） / ¥{{ prepareInfo.shippedAmount || '0' }}</text>
        </view>
        <view class="info-row">
          <u-icon name="clock" size="20" color="#86909C" />
          <text class="label">待出库</text>
          <text class="value pending">{{ prepareInfo.pendingQuantity || 0 }}（拆） / ¥{{ prepareInfo.pendingAmount || '0' }}</text>
        </view>
        <view class="info-row">
          <u-icon name="calendar" size="20" color="#86909C" />
          <text class="label">创建时间</text>
          <text class="value">{{ formatTime(prepareInfo.createTime) }}</text>
        </view>
        <!-- 双审流程信息（订单备货/方案备货通用） -->
        <template>
          <view class="info-row">
            <u-icon name="checkmark-circle-fill" size="20" color="#86909C" />
            <text class="label">审核状态</text>
            <text class="value" :class="String(prepareInfo.auditStatus) === '4' ? 'shipped' : 'pending'">
              {{ getAuditStatusName(prepareInfo.auditStatus) }}
            </text>
          </view>
          <view class="info-row" v-if="!prepareInfo.planId">
            <u-icon name="list" size="20" color="#86909C" />
            <text class="label">涉及订单</text>
            <text class="value">{{ prepareInfo.orderCount || 0 }}单</text>
            <text class="label" style="margin-left: 24rpx; min-width: auto;">涉及门店</text>
            <text class="value">{{ prepareInfo.storeCount || 0 }}家</text>
          </view>
          <view class="info-row">
            <u-icon name="list-dot" size="20" color="#86909C" />
            <text class="label">理论总数</text>
            <text class="value">{{ prepareInfo.totalQuantity || 0 }}（拆）</text>
            <text class="label" style="margin-left: 24rpx; min-width: auto;">实际发货</text>
            <text class="value" :class="{ highlight: Number(prepareInfo.totalActualQuantity) !== Number(prepareInfo.totalQuantity) }">
              {{ prepareInfo.totalActualQuantity || 0 }}（拆）
            </text>
          </view>
          <view class="info-row" v-if="!prepareInfo.planId && Number(prepareInfo.totalDebtAmount) > 0">
            <u-icon name="rmb-circle" size="20" color="#F53F3F" />
            <text class="label">欠款汇总</text>
            <text class="value reject">¥{{ prepareInfo.totalDebtAmount }}</text>
            <text class="label" style="margin-left: 24rpx; min-width: auto;">影响货品</text>
            <text class="value reject">{{ prepareInfo.debtAffectQuantity || 0 }}支</text>
          </view>
          <view class="info-row" v-if="prepareInfo.adjustReason">
            <u-icon name="info-circle" size="20" color="#FF7D00" />
            <text class="label">{{ prepareInfo.planId ? '调整原因' : '欠款决策' }}</text>
            <text class="value" style="color: #FF7D00;">{{ prepareInfo.adjustReason }}</text>
          </view>
          <view class="info-row" v-if="prepareInfo.enterpriseApproverName || prepareInfo.enterpriseApprovedAt">
            <u-icon name="account" size="20" color="#86909C" />
            <text class="label">企业审核</text>
            <text class="value">{{ prepareInfo.enterpriseApproverName || '-' }} {{ formatTime(prepareInfo.enterpriseApprovedAt) }}</text>
          </view>
          <view class="info-row" v-if="prepareInfo.financeApproverName || prepareInfo.financeApprovedAt">
            <u-icon name="rmb-circle" size="20" color="#86909C" />
            <text class="label">财务审核</text>
            <text class="value">{{ prepareInfo.financeApproverName || '-' }} {{ formatTime(prepareInfo.financeApprovedAt) }}</text>
          </view>
          <view class="info-row reject-row" v-if="prepareInfo.enterpriseRejectReason">
            <u-icon name="info-circle" size="20" color="#F53F3F" />
            <text class="label">企业驳回</text>
            <text class="value reject">{{ prepareInfo.enterpriseRejectReason }}</text>
          </view>
          <view class="info-row reject-row" v-if="prepareInfo.financeRejectReason">
            <u-icon name="info-circle" size="20" color="#F53F3F" />
            <text class="label">财务驳回</text>
            <text class="value reject">{{ prepareInfo.financeRejectReason }}</text>
          </view>
        </template>
      </view>
    </view>

    <view class="tabs-section">
      <view class="tabs-header">
        <view
          class="tab-item"
          :class="{ active: activeTab === 'items' }"
          @click="activeTab = 'items'"
        >
          <text>库存明细</text>
        </view>
        <view
          class="tab-item"
          :class="{ active: activeTab === 'orders' }"
          @click="activeTab = 'orders'"
        >
          <text>{{ prepareInfo.planId ? '关联方案' : '关联订单' }}</text>
        </view>
      </view>

      <view v-if="activeTab === 'items'" class="tab-content">
        <view v-if="itemList.length > 0" class="item-list">
          <view v-for="(item, idx) in itemList" :key="item.prepareItemId" class="item-card">
            <view class="item-header">
              <view class="item-left">
                <text class="item-index">{{ idx + 1 }}.</text>
                <text class="item-name">{{ item.productName || '-' }}</text>
              </view>
              <view class="item-right">
                <text class="item-code">{{ item.productCode || '' }}</text>
              </view>
            </view>

            <view class="item-body">
              <view class="info-line">
                <view class="info-left">
                  <text class="info-label">单位</text>
                  <text class="info-value">{{ item.unitLabel || '-' }}</text>
                </view>
                <view class="info-right">
                  <text class="info-label">规格</text>
                  <text class="info-value">{{ item.specLabel || '-' }}</text>
                </view>
              </view>
              <view v-if="item.packQty > 1" class="info-line">
                <view class="info-left">
                  <text class="info-label">换算</text>
                  <text class="info-value convert">1{{ item.unitLabel }}={{ item.packQty }}{{ item.specLabel }}</text>
                </view>
              </view>
              <view class="info-line">
                <view class="info-left">
                  <text class="info-label">总数量</text>
                  <text class="info-value">{{ formatItemQty(item.totalQuantity, item.packQty, item.unitLabel, item.specLabel) }}</text>
                </view>
                <view class="info-right">
                  <text class="info-label">出货价</text>
                  <text class="info-value price">¥{{ getItemPrice(item) }}/{{ item.unitType === '1' ? item.unitLabel : item.specLabel }}</text>
                </view>
              </view>
              <view class="info-line">
                <view class="info-left">
                  <text class="info-label">理论数量</text>
                  <text class="info-value">{{ item.theoryQuantity ?? item.quantity }}{{ item.specLabel }}（拆）</text>
                </view>
                <view class="info-right">
                  <text class="info-label">实际数量</text>
                  <text class="info-value" :class="{ 'actual-diff': Number(item.actualQuantity ?? item.quantity) !== Number(item.theoryQuantity ?? item.quantity) }">
                    {{ item.actualQuantity ?? item.quantity }}{{ item.specLabel }}（拆）
                  </text>
                </view>
              </view>
              <view class="info-line" v-if="calcItemDiff(item) !== 0">
                <view class="info-left">
                  <text class="info-label">差异数量</text>
                  <text class="info-value reject">{{ calcItemDiff(item) }}{{ item.specLabel }}（拆）</text>
                </view>
              </view>
              <view class="info-line">
                <view class="info-left">
                  <text class="info-label">金额</text>
                  <text class="info-value amount">¥{{ item.amount || '0.00' }}</text>
                </view>
                <view class="info-right">
                  <text class="info-label">待出库金额</text>
                  <text class="info-value">¥{{ item.remainingAmount ?? item.pendingAmount ?? '0.00' }}</text>
                </view>
              </view>
              <view class="info-line">
                <view class="info-left">
                  <text class="info-label">已出库</text>
                  <text class="info-value shipped">{{ item.shippedQuantity }}{{ item.specLabel }}</text>
                </view>
                <view class="info-right">
                  <text class="info-label">待出库</text>
                  <text class="info-value pending">{{ item.pendingQuantity }}{{ item.specLabel }}</text>
                </view>
              </view>
              <view v-if="item.adjustReason" class="info-line">
                <view class="info-left">
                  <text class="info-label">调整原因</text>
                  <text class="info-value adjust-reason">{{ item.adjustReason }}</text>
                </view>
              </view>
            </view>
          </view>
        </view>
        <u-empty v-else mode="data" text="暂无库存明细" :marginTop="40"></u-empty>
      </view>

      <view v-if="activeTab === 'orders'" class="tab-content">
        <!-- 方案备货：显示方案详细信息 -->
        <view v-if="prepareInfo.planId" class="plan-info-card">
          <view class="info-line">
            <view class="info-left">
              <text class="info-label">方案编号</text>
              <text class="info-value">{{ prepareInfo.planNo || '-' }}</text>
            </view>
          </view>
          <view class="info-line">
            <view class="info-left">
              <text class="info-label">方案名称</text>
              <text class="info-value">{{ prepareInfo.planName || '-' }}</text>
            </view>
          </view>
          <view class="info-line">
            <view class="info-left">
              <text class="info-label">方案金额</text>
              <text class="info-value amount">¥{{ formatAmount(prepareInfo.planAmount) }}</text>
            </view>
          </view>
          <view class="info-line">
            <view class="info-left">
              <text class="info-label">配赠金额</text>
              <text class="info-value amount">¥{{ formatAmount(prepareInfo.giftAmount) }}</text>
            </view>
          </view>
          <view class="info-line">
            <view class="info-left">
              <text class="info-label">已出库金额</text>
              <text class="info-value amount">¥{{ formatAmount(prepareInfo.shippedAmount) }}</text>
            </view>
          </view>
          <view class="info-line">
            <view class="info-left">
              <text class="info-label">剩余可备金额</text>
              <text class="info-value amount">¥{{ formatAmount(prepareInfo.remainingAmount) }}</text>
            </view>
          </view>
        </view>
        <!-- 订单备货：显示关联订单列表 -->
        <view v-else>
          <view v-if="orderList.length > 0" class="order-list">
            <view v-for="(order, idx) in orderList" :key="order.orderId" class="order-card" @click="toggleOrderExpand(order.orderId)">
              <view class="order-header">
                <text class="order-no">{{ order.orderNo || '-' }}</text>
                <view class="order-status-tag" :class="getOrderStatusClass(order)">
                  {{ getOrderStatusName(order) }}
                </view>
              </view>
              <view class="order-body">
                <view class="info-line">
                  <view class="info-left">
                    <text class="info-label">客户</text>
                    <text class="info-value">{{ order.customerName || '-' }}</text>
                  </view>
                  <view class="info-right">
                    <text class="info-label">订单金额</text>
                    <text class="info-value amount">¥{{ order.orderAmount || order.dealAmount || '0' }}</text>
                  </view>
                </view>
                <view class="info-line" v-if="order.packageName">
                  <view class="info-left">
                    <text class="info-label">套餐</text>
                    <text class="info-value">{{ order.packageName }}</text>
                  </view>
                </view>
                <view class="info-line">
                  <view class="info-left">
                    <text class="info-label">现金</text>
                    <text class="info-value">¥{{ order.cashAmount || '0' }}</text>
                  </view>
                  <view class="info-right">
                    <text class="info-label">耗卡</text>
                    <text class="info-value">¥{{ order.consumedAmount || '0' }}</text>
                  </view>
                </view>
                <view class="info-line">
                  <view class="info-left">
                    <text class="info-label">赠送</text>
                    <text class="info-value">¥{{ order.giftAmount || '0' }}</text>
                  </view>
                  <view class="info-right">
                    <text class="info-label">欠款</text>
                    <text class="info-value debt">¥{{ order.debtAmount || '0' }}</text>
                  </view>
                </view>
                <view class="info-line">
                  <view class="info-left">
                    <text class="info-label">开单员工</text>
                    <text class="info-value">{{ order.creatorUserName || '-' }}</text>
                  </view>
                  <view class="info-right">
                    <text class="info-label">创建时间</text>
                    <text class="info-value">{{ formatTime(order.createTime) }}</text>
                  </view>
                </view>
                <view v-if="isOrderExpanded(order.orderId) && order.orderItems && order.orderItems.length" class="order-items-expand">
                  <view class="expand-title">套餐品项明细</view>
                  <view v-for="(oi, oiIdx) in order.orderItems" :key="oiIdx" class="expand-item">
                    <text class="expand-name">{{ oi.productName || '-' }}</text>
                    <text class="expand-qty">x{{ oi.quantity }}</text>
                    <text class="expand-price">¥{{ oi.unitPrice }}</text>
                    <text class="expand-amount">¥{{ oi.dealAmount }}</text>
                  </view>
                </view>
                <view v-if="order.orderItems && order.orderItems.length" class="expand-toggle">
                  <text>{{ isOrderExpanded(order.orderId) ? '收起明细' : '展开品项明细' }}</text>
                  <u-icon :name="isOrderExpanded(order.orderId) ? 'arrow-up' : 'arrow-down'" size="12" color="#3D6DF7"></u-icon>
                </view>
              </view>
            </view>
          </view>
          <u-empty v-else mode="data" text="暂无关联订单" :marginTop="40"></u-empty>
        </view>
      </view>
    </view>

    <!-- 底部操作按钮 -->
    <view v-if="hasBottomActions" class="bottom-bar">
      <u-button v-if="canEdit" type="primary" plain text="编辑" @click="openEditPopup" style="flex: 1"></u-button>
      <u-button v-if="canSubmit" type="warning" plain text="提交审核" @click="handleSubmitAudit" style="flex: 1"></u-button>
      <u-button v-if="canEnterpriseAudit" type="warning" text="企业审核" @click="openAuditPopup('enterprise')" style="flex: 1"></u-button>
      <u-button v-if="canFinanceAudit" type="warning" text="财务审核" @click="openAuditPopup('finance')" style="flex: 1"></u-button>
      <u-button v-if="canCancel" type="error" text="取消备货" @click="handleCancel" style="flex: 1"></u-button>
      <u-button v-if="canStockOut && checkPermi('business:stockPrepare:createStockOut')" type="primary" text="出库" @click="openStockOutPopup" style="flex: 1"></u-button>
    </view>

    <!-- 出库弹窗 -->
    <u-popup :show="stockOutOpen" mode="bottom" round="16" @close="stockOutOpen = false">
      <view class="stock-out-popup">
        <view class="popup-title-bar">
          <text class="popup-title">出库</text>
          <u-icon name="close" size="20" @click="stockOutOpen = false"></u-icon>
        </view>

        <view class="warehouse-selector-bar" @click="showWarehousePicker = true">
          <text class="warehouse-label">出库仓库</text>
          <view class="warehouse-value-wrap">
            <text v-if="warehouseList.length === 0" class="warehouse-placeholder">您没有仓库权限，请联系管理员</text>
            <text v-else-if="!currentWarehouseId" class="warehouse-placeholder">请选择仓库</text>
            <text v-else class="warehouse-name">{{ currentWarehouse?.warehouseName || '-' }}</text>
            <u-icon name="arrow-right" size="14" color="#86909C"></u-icon>
          </view>
        </view>

        <scroll-view scroll-y class="stock-out-scroll">
          <view class="stock-out-scroll-inner">
          <view v-for="(item, idx) in stockOutItems" :key="item.prepareItemId" class="stock-out-item">
            <view class="stock-out-header">
              <text class="stock-out-name">{{ item.productName }}</text>
              <view class="stock-out-pending">待出库: {{ item.pendingQuantity }}{{ item.specLabel }}</view>
            </view>

            <view v-if="item.packQty > 1" class="stock-out-convert">
              1{{ item.unitLabel }}={{ item.packQty }}{{ item.specLabel }}
            </view>

            <view class="stock-out-form">
              <view class="form-row">
                <text class="form-label">单位类型</text>
                <view class="unit-type-btns">
                  <view
                    class="unit-btn"
                    :class="{ active: item.unitType === '1' }"
                    @click="onUnitTypeChange(idx, '1')"
                  >主单位(整)</view>
                  <view
                    class="unit-btn"
                    :class="{ active: item.unitType === '2' }"
                    @click="onUnitTypeChange(idx, '2')"
                  >副单位(拆)</view>
                </view>
              </view>
              <view class="form-row">
                <text class="form-label">数量</text>
                <view class="qty-input-wrap">
                  <u-number-box
                    v-model="item.outQuantity"
                    :min="0"
                    :max="getStockOutMaxQty(item)"
                    inputWidth="100"
                    buttonSize="28"
                    @change="onQuantityChange(idx, $event)"
                  ></u-number-box>
                  <text class="qty-unit">{{ item.unitType === '1' ? item.unitLabel : item.specLabel }}</text>
                </view>
              </view>
              <view class="form-row">
                <text class="form-label">单价</text>
                <text class="form-value price">¥{{ (Number(item.outPrice) || 0).toFixed(2) }}/{{ item.unitType === '1' ? item.unitLabel : item.specLabel }}</text>
              </view>
              <view class="form-row">
                <text class="form-label">金额</text>
                <text class="form-value amount">¥{{ item.outAmount }}</text>
              </view>
            </view>
          </view>
          </view>
        </scroll-view>

        <view class="stock-out-summary">
          <text>出库总数量：<text class="summary-value">{{ stockOutTotalDisplayQty }}</text></text>
          <text style="margin-left: 24rpx;">出库总金额：<text class="summary-value">¥{{ stockOutTotalAmount }}</text></text>
        </view>

        <view class="stock-out-actions">
          <u-button type="info" plain text="取消" @click="stockOutOpen = false"></u-button>
          <u-button type="primary" text="确认出库" @click="submitStockOut"></u-button>
        </view>
      </view>
    </u-popup>

    <!-- 仓库选择器 -->
    <u-picker
      :show="showWarehousePicker"
      :columns="[warehouseList.map(w => ({ label: w.warehouseName, value: w.warehouseId }))]"
      keyName="label"
      @confirm="onWarehouseConfirm"
      @cancel="showWarehousePicker = false"
      @close="showWarehousePicker = false"
    ></u-picker>

    <!-- 编辑备货货品弹窗（仅订单备货草稿） -->
    <u-popup :show="editOpen" mode="bottom" round="16" @close="editOpen = false">
      <view class="edit-popup">
        <view class="popup-title-bar">
          <text class="popup-title">编辑备货货品</text>
          <u-icon name="close" size="20" @click="editOpen = false"></u-icon>
        </view>

        <view class="edit-tip">
          <u-icon name="info-circle" size="14" color="#3D6DF7"></u-icon>
          <text>理论数量由订单套餐自动汇总（只读）；实际数量为发货数量，可调整但不能超过理论数量；调整后请填写调整原因。</text>
        </view>

        <scroll-view scroll-y class="edit-scroll">
          <view class="edit-scroll-inner">
            <view v-for="(item, idx) in editItems" :key="item.itemId" class="edit-item">
              <view class="edit-item-header">
                <text class="edit-item-name">{{ item.productName || '-' }}</text>
                <text v-if="item.packQty > 1" class="edit-item-convert">1{{ item.unitLabel }}={{ item.packQty }}{{ item.specLabel }}</text>
              </view>
              <view class="edit-item-body">
                <view class="edit-form-row">
                  <text class="edit-form-label">出货价(拆)</text>
                  <text class="edit-form-value price">¥{{ (Number(item.salePrice) || 0).toFixed(2) }}</text>
                  <text class="edit-form-label" style="margin-left: 24rpx;">理论数量</text>
                  <text class="edit-form-value">{{ item.theoryQuantity }}{{ item.specLabel }}</text>
                </view>
                <view class="edit-form-row">
                  <text class="edit-form-label">实际数量</text>
                  <view class="edit-qty-wrap">
                    <u-number-box
                      v-model="item.actualQuantity"
                      :min="0"
                      :max="item.theoryQuantity"
                      integer
                      inputWidth="100"
                      buttonSize="28"
                    ></u-number-box>
                    <text class="qty-unit">{{ item.specLabel }}</text>
                    <text v-if="calcItemDiff(item) !== 0" class="edit-diff-text">差异 {{ calcItemDiff(item) }}</text>
                  </view>
                </view>
                <view class="edit-form-row">
                  <text class="edit-form-label">调整原因</text>
                  <input
                    class="edit-reason-input"
                    type="text"
                    v-model="item.adjustReason"
                    placeholder="请输入调整原因"
                    maxlength="200"
                    placeholder-class="edit-reason-placeholder"
                  />
                </view>
              </view>
            </view>
          </view>
        </scroll-view>

        <view class="edit-actions">
          <u-button type="success" plain text="调整关联订单" @click="goEditOrders" style="flex: 1"></u-button>
          <u-button type="info" plain text="取消" @click="editOpen = false" style="flex: 1"></u-button>
          <u-button type="primary" text="保存" :loading="editSubmitting" @click="submitEditProducts" style="flex: 1"></u-button>
        </view>
      </view>
    </u-popup>

    <!-- 审核弹窗（企业审核/财务审核共用） -->
    <u-popup :show="auditOpen" mode="center" round="16" @close="auditOpen = false">
      <view class="audit-popup">
        <view class="audit-title">{{ auditForm.type === 'enterprise' ? '备货单企业审核' : '备货单财务审核' }}</view>
        <view class="audit-no">备货单号：{{ auditForm.prepareNo }}</view>
        <view class="audit-form">
          <view class="audit-row">
            <text class="audit-label">审核结果</text>
            <view class="audit-options">
              <view class="audit-option" :class="{ active: auditForm.action === 'approve' }" @click="auditForm.action = 'approve'">通过</view>
              <view class="audit-option reject" :class="{ active: auditForm.action === 'reject' }" @click="auditForm.action = 'reject'">驳回</view>
            </view>
          </view>
          <view v-if="auditForm.action === 'reject'" class="audit-row" style="display: block;">
            <view class="audit-label" style="margin-bottom: 12rpx;"><text class="required">*</text> 驳回原因</view>
            <textarea
              class="audit-reason"
              v-model="auditForm.reason"
              placeholder="请填写驳回原因（必填）"
              maxlength="500"
              :auto-height="false"
            ></textarea>
          </view>
        </view>
        <view class="audit-actions">
          <u-button type="info" plain text="取消" @click="auditOpen = false"></u-button>
          <u-button type="primary" text="确定" :loading="auditSubmitting" @click="submitAudit"></u-button>
        </view>
      </view>
    </u-popup>

    <!-- 忽略全部照发确认弹窗（原因必填） -->
    <u-popup :show="shipAllOpen" mode="center" round="16" @close="shipAllOpen = false">
      <view class="audit-popup">
        <view class="audit-title">忽略全部照发</view>
        <view class="audit-no">备货单号：{{ prepareInfo.prepareNo }}</view>
        <view class="audit-form">
          <view class="audit-row" style="display: block;">
            <view class="audit-label" style="margin-bottom: 12rpx;"><text class="required">*</text> 确认说明</view>
            <textarea
              class="audit-reason"
              v-model="shipAllReason"
              placeholder="如：已确认欠款订单仍全额发货，需跟进回款"
              maxlength="500"
              :auto-height="false"
            ></textarea>
          </view>
        </view>
        <view class="audit-actions">
          <u-button type="info" plain text="取消" @click="shipAllOpen = false"></u-button>
          <u-button type="primary" text="确定" :loading="shipAllSubmitting" @click="submitShipAll"></u-button>
        </view>
      </view>
    </u-popup>
  </view>
</template>

<script setup>
/**
 * @description 备货详情页 - 备货明细与出库操作
 * @description 展示备货基本信息、库存明细和关联订单两个Tab，
 * 支持出库操作（选择货品、设置单位类型/数量/价格）
 */
import { ref, reactive, computed, onMounted } from 'vue'
import { onShow } from '@dcloudio/uni-app'
import { getStockPrepare, createStockOutFromPrepare, cancelPrepare, submitPrepare, enterpriseAuditPrepare, financeAuditPrepare, updatePrepareProducts, debtQuickAdjust } from '@/api/business/stockPrepare'
import { useWarehouse } from '@/composables/useWarehouse'
import { checkPermi } from '@/utils/permission'

const { currentWarehouseId, warehouseList, currentWarehouse, loadWarehouses, setCurrentWarehouse } = useWarehouse()
const prepareId = ref(null)
const prepareInfo = ref({})
const itemList = ref([])
const orderList = ref([])
const activeTab = ref('items')
const stockOutOpen = ref(false)
const stockOutItems = ref([])
const showWarehousePicker = ref(false)

// ===== 编辑弹窗（仅订单备货草稿） =====
const editOpen = ref(false)
const editItems = ref([])
const editSubmitting = ref(false)

// ===== 审核弹窗（企业/财务共用） =====
const auditOpen = ref(false)
const auditSubmitting = ref(false)
const auditForm = reactive({
  prepareId: null,
  prepareNo: '',
  type: 'enterprise',  // enterprise=企业审核 / finance=财务审核
  action: 'approve',   // approve=通过 / reject=驳回
  reason: ''
})

// ===== 欠款快捷处理（忽略全部照发弹窗） =====
const shipAllOpen = ref(false)
const shipAllSubmitting = ref(false)
const shipAllReason = ref('')

/** 是否可欠款快捷处理：订单备货草稿 + 编辑权限 */
const canDebtAdjust = computed(() => {
  return prepareInfo.value.status === '0' &&
         String(prepareInfo.value.auditStatus) === '0' &&
         !prepareInfo.value.planId &&
         checkPermi('business:stockPrepare:edit')
})

/** 明细差异数量 = 理论 - 实际 */
function calcItemDiff(item) {
  return Number(item.theoryQuantity ?? item.quantity ?? 0) - Number(item.actualQuantity ?? item.quantity ?? 0)
}

/** 欠款快捷处理（ratio=按欠款比例扣减 no_ship=欠款订单整单不发） */
function handleDebtAdjust(action) {
  const tip = action === 'ratio'
    ? '将按欠款金额占订单金额的比例扣减实际发货数量，是否继续？'
    : '存在未结清欠款的订单所对应的货品将全部不发，是否继续？'
  uni.showModal({
    title: '确认操作',
    content: tip,
    success: async (res) => {
      if (!res.confirm) return
      try {
        uni.showLoading({ title: '处理中...' })
        await debtQuickAdjust(prepareId.value, action)
        uni.showToast({ title: '欠款处理已应用', icon: 'success' })
        loadDetail()
      } catch (e) {
        uni.showToast({ title: e.message || '处理失败', icon: 'none' })
      } finally {
        uni.hideLoading()
      }
    }
  })
}

/** 打开忽略全部照发弹窗 */
function openShipAllPopup() {
  shipAllReason.value = ''
  shipAllOpen.value = true
}

/** 提交忽略全部照发（原因必填） */
async function submitShipAll() {
  if (!shipAllReason.value.trim()) {
    uni.showToast({ title: '请填写确认全额发货的说明', icon: 'none' })
    return
  }
  shipAllSubmitting.value = true
  try {
    await debtQuickAdjust(prepareId.value, 'ship_all', shipAllReason.value)
    uni.showToast({ title: '已忽略欠款，全部照发', icon: 'success' })
    shipAllOpen.value = false
    loadDetail()
  } catch (e) {
    uni.showToast({ title: e.message || '处理失败', icon: 'none' })
  } finally {
    shipAllSubmitting.value = false
  }
}

// ===== 关联订单品项明细展开状态 =====
const expandedOrderIds = ref([])

/** 是否可编辑：备货草稿（status=0 且 auditStatus=0，订单/方案备货均可）+ 编辑权限 */
const canEdit = computed(() => {
  return prepareInfo.value.status === '0' &&
         String(prepareInfo.value.auditStatus) === '0' &&
         checkPermi('business:stockPrepare:edit')
})

/** 是否可提交审核：备货草稿（订单/方案备货均走双审流程，无权限限制，对齐 Web） */
const canSubmit = computed(() => {
  return prepareInfo.value.status === '0' &&
         String(prepareInfo.value.auditStatus) === '0'
})

/** 是否可企业审核：待企业审核状态 + 权限 */
const canEnterpriseAudit = computed(() => {
  return prepareInfo.value.status === '0' &&
         String(prepareInfo.value.auditStatus) === '1' &&
         checkPermi('business:stockPrepare:enterpriseAudit')
})

/** 是否可财务审核：待财务审核状态 + 权限 */
const canFinanceAudit = computed(() => {
  return prepareInfo.value.status === '0' &&
         String(prepareInfo.value.auditStatus) === '3' &&
         checkPermi('business:stockPrepare:financeAudit')
})

/** 是否可出库：未完成/未取消，且已通过财务审核（auditStatus=4，订单/方案备货统一口径）
 * 修复原实现方案备货跳过审核即可出库的漏洞，对齐 Web 端守卫 */
const canStockOut = computed(() => {
  const status = prepareInfo.value.status
  if (status === '2' || status === '3') return false
  return String(prepareInfo.value.auditStatus) === '4'
})

const canCancel = computed(() => {
  // 仅草稿（status='0' 且 auditStatus='0'）可取消，已提交审核/已发货均不可取消
  return prepareInfo.value.status === '0' &&
         String(prepareInfo.value.auditStatus) === '0'
})

/** 底部操作栏是否有可显示按钮 */
const hasBottomActions = computed(() => {
  return canEdit.value || canSubmit.value || canEnterpriseAudit.value ||
         canFinanceAudit.value || canCancel.value ||
         (canStockOut.value && checkPermi('business:stockPrepare:createStockOut'))
})

/** 出库总数量展示 */
const stockOutTotalDisplayQty = computed(() => {
  return stockOutItems.value
    .filter(item => item.outQuantity > 0)
    .map(item => {
      const label = item.unitType === '1' ? item.unitLabel : item.specLabel
      return (item.outQuantity || 0) + label
    })
    .join(' + ') || '0'
})

/** 出库总金额 */
const stockOutTotalAmount = computed(() => {
  return stockOutItems.value
    .reduce((sum, item) => sum + parseFloat(item.outAmount || 0), 0)
    .toFixed(2)
})

/** 明细出货价：按备货快照拆价换算（主单位=拆价×换算比），与出库计价口径一致 */
function getItemPrice(item) {
  const specPrice = Number(item.salePrice) || 0
  const price = item.unitType === '1' ? specPrice * (item.packQty || 1) : specPrice
  return price.toFixed(2)
}

/** 状态编码映射为中文名称 */
function getStatusName(value) {
  const map = { '0': '待出库', '1': '部分出库', '2': '已完成', '3': '已取消' }
  return map[value] || '-'
}

/** 状态编码映射为样式类名 */
function getStatusClass(value) {
  const map = { '0': 'status-pending', '1': 'status-partial', '2': 'status-done' }
  return map[value] || 'status-pending'
}

/** 审核状态编码映射为中文名称（订单备货双审流程） */
function getAuditStatusName(value) {
  const map = { '0': '草稿', '1': '待企业审核', '2': '企业已审核', '3': '待财务审核', '4': '财务已审核' }
  return map[String(value)] || '-'
}

/** 审核状态编码映射为样式类名（待审橙、已审绿） */
function getAuditStatusClass(value) {
  const map = { '1': 'status-audit-wait', '3': 'status-audit-wait', '4': 'status-audit-done' }
  return map[String(value)] || 'status-audit-wait'
}

/** 订单状态映射为中文名称（快照'5'=已退单优先） */
function getOrderStatusName(order) {
  if (String(order.orderStatusSnapshot) === '5') return '已退单'
  const map = { '2': '已完成', '5': '已退款' }
  return map[String(order.orderStatus)] || '-'
}

/** 订单状态映射为样式类名 */
function getOrderStatusClass(order) {
  if (String(order.orderStatusSnapshot) === '5') return 'status-returned'
  if (String(order.orderStatus) === '2') return 'status-2'
  return 'status-0'
}

/** 切换关联订单品项明细展开状态 */
function toggleOrderExpand(orderId) {
  const idx = expandedOrderIds.value.indexOf(orderId)
  if (idx >= 0) {
    expandedOrderIds.value.splice(idx, 1)
  } else {
    expandedOrderIds.value.push(orderId)
  }
}

/** 关联订单品项明细是否展开 */
function isOrderExpanded(orderId) {
  return expandedOrderIds.value.includes(orderId)
}

function formatAmount(val) {
  const num = parseFloat(val)
  if (isNaN(num)) return '0.00'
  return num.toFixed(2)
}

function formatTime(time) {
  if (!time) return ''
  return String(time).substring(0, 16)
}

/**
 * 将最小单位数量转为可读格式
 * @param {number} qty - 最小单位数量
 * @param {number} packQty - 换算比（1主单位=packQty副单位）
 * @param {string} unitLabel - 主单位标签，如"箱"
 * @param {string} specLabel - 副单位标签，如"个"
 * @returns {string} 格式化后的数量字符串，如"1箱（10个）"、"5箱"、"10个"
 */
function formatItemQty(qty, packQty, unitLabel, specLabel) {
  if (qty === 0 || qty === null || qty === undefined) return '0'
  qty = Number(qty)
  packQty = Number(packQty) || 1
  if (packQty > 1 && specLabel) {
    const mainQty = Math.floor(qty / packQty)
    const subQty = qty % packQty
    let result = ''
    if (mainQty > 0) {
      result = mainQty + unitLabel
    }
    if (subQty > 0) {
      if (mainQty > 0) {
        result += '（' + subQty + specLabel + '）'
      } else {
        result = subQty + specLabel
      }
    } else if (mainQty > 0) {
      result += '（' + qty + specLabel + '）'
    }
    return result || '0'
  }
  if (unitLabel && packQty <= 1) {
    return qty + unitLabel
  }
  return String(qty)
}

/** 加载备货详情 */
async function loadDetail() {
  if (!prepareId.value) return
  try {
    uni.showLoading({ title: '加载中...' })
    const response = await getStockPrepare(prepareId.value)
    const data = response.data || response
    prepareInfo.value = data
    itemList.value = data.items || []
    orderList.value = data.orders || []
  } catch (e) {
    console.error('加载备货详情失败:', e)
    uni.showToast({ title: '加载失败', icon: 'none' })
  } finally {
    uni.hideLoading()
  }
}

// ===== 编辑弹窗 =====
/** 打开编辑：方案备货草稿跳转方案备货编辑页（支持增删货品/超额调整原因），订单备货打开明细编辑弹窗 */
function openEditPopup() {
  if (prepareInfo.value.planId) {
    uni.navigateTo({
      url: `/pages/business/plan/prepare?prepareId=${prepareId.value}`
    })
    return
  }
  editItems.value = itemList.value.map(item => ({
    ...item,
    theoryQuantity: item.theoryQuantity ?? item.quantity ?? 0,
    actualQuantity: item.actualQuantity ?? item.quantity ?? 0,
    adjustReason: item.adjustReason || ''
  }))
  editOpen.value = true
}

/** 保存编辑的货品实际数量（仅草稿状态） */
async function submitEditProducts() {
  const invalidItem = editItems.value.find(item =>
    Number(item.actualQuantity) !== Number(item.theoryQuantity ?? item.quantity) && !(item.adjustReason || '').trim())
  if (invalidItem) {
    uni.showToast({ title: `货品【${invalidItem.productName}】请填写调整原因`, icon: 'none' })
    return
  }
  const items = editItems.value.map(item => ({
    itemId: item.itemId ?? item.prepareItemId,
    actualQuantity: item.actualQuantity,
    adjustReason: item.adjustReason
  }))
  editSubmitting.value = true
  try {
    await updatePrepareProducts(prepareId.value, items)
    uni.showToast({ title: '货品数量已更新', icon: 'success' })
    editOpen.value = false
    loadDetail()
  } catch (e) {
    uni.showToast({ title: e.message || '保存失败', icon: 'none' })
  } finally {
    editSubmitting.value = false
  }
}

/** 跳转订单选择页调整关联订单（编辑模式） */
function goEditOrders() {
  editOpen.value = false
  uni.navigateTo({
    url: `/pages/business/stockPrepare/selectOrder?prepareId=${prepareId.value}&edit=1`
  })
}

// ===== 审核流程 =====
/** 提交审核（草稿→待企业审核） */
function handleSubmitAudit() {
  uni.showModal({
    title: '确认提交',
    content: `确认提交备货单「${prepareInfo.value.prepareNo || ''}」进行企业审核吗？`,
    success: async (res) => {
      if (!res.confirm) return
      try {
        uni.showLoading({ title: '提交中...' })
        await submitPrepare(prepareId.value)
        uni.showToast({ title: '已提交企业审核', icon: 'success' })
        loadDetail()
      } catch (e) {
        uni.showToast({ title: e.message || '提交失败', icon: 'none' })
      } finally {
        uni.hideLoading()
      }
    }
  })
}

/** 打开审核弹窗（type: enterprise=企业审核 / finance=财务审核） */
function openAuditPopup(type) {
  auditForm.prepareId = prepareId.value
  auditForm.prepareNo = prepareInfo.value.prepareNo || ''
  auditForm.type = type
  auditForm.action = 'approve'
  auditForm.reason = ''
  auditOpen.value = true
}

/** 提交审核结果（通过/驳回） */
async function submitAudit() {
  if (auditForm.action === 'reject' && !auditForm.reason.trim()) {
    uni.showToast({ title: '请填写驳回原因', icon: 'none' })
    return
  }
  auditSubmitting.value = true
  try {
    const request = auditForm.type === 'enterprise'
      ? enterpriseAuditPrepare(auditForm.prepareId, auditForm.action, auditForm.reason)
      : financeAuditPrepare(auditForm.prepareId, auditForm.action, auditForm.reason)
    const response = await request
    uni.showToast({ title: response?.msg || '审核成功', icon: 'success' })
    auditOpen.value = false
    loadDetail()
  } catch (e) {
    uni.showToast({ title: e.message || '审核失败', icon: 'none' })
  } finally {
    auditSubmitting.value = false
  }
}

/** 取消备货 */
async function handleCancel() {
  uni.showModal({
    title: '确认取消',
    content: '取消后可重新备货，确认取消该备货单吗？',
    success: async (res) => {
      if (!res.confirm) return
      try {
        uni.showLoading({ title: '取消中...' })
        await cancelPrepare(prepareId.value)
        uni.showToast({ title: '取消成功', icon: 'success' })
        setTimeout(() => {
          uni.navigateBack()
        }, 1000)
      } catch (e) {
        uni.showToast({ title: e.message || '取消失败', icon: 'none' })
      } finally {
        uni.hideLoading()
      }
    }
  })
}

/** 打开出库弹窗，初始化出库数据 */
function openStockOutPopup() {
  stockOutItems.value = itemList.value.map(item => {
    const packQty = item.packQty || 1
    // 继承备货明细单位类型（方案备货支持副单位/拆零备货；订单备货明细默认主单位）
    const unitType = String(item.unitType || '1')
    const maxQty = unitType === '1' && packQty > 1
      ? Math.floor((item.pendingQuantity || 0) / packQty)
      : (item.pendingQuantity || 0)
    // 计价基准：备货明细快照拆单价（与后端出库计价一致）
    const snapshotSpecPrice = Number(item.salePrice) || 0
    const mainPrice = packQty > 1 ? snapshotSpecPrice * packQty : snapshotSpecPrice
    const outPrice = unitType === '1' ? mainPrice : snapshotSpecPrice
    return {
      prepareItemId: item.prepareItemId,
      itemId: item.prepareItemId,  // 后端需要 item_id
      productId: item.productId,
      productName: item.productName,
      unitLabel: item.unitLabel,
      specLabel: item.specLabel,
      packQty: packQty,
      pendingQuantity: item.pendingQuantity || 0,
      snapshotSpecPrice: snapshotSpecPrice,  // 备货快照拆价（副单位）
      mainPrice: mainPrice,                  // 快照换算主价（主单位）
      unitType: unitType,
      outQuantity: maxQty,
      outPrice: outPrice,  // 出货价（只读展示，后端按快照拆价计）
      outAmount: (maxQty * outPrice).toFixed(2)
    }
  })
  stockOutOpen.value = true
}

/** 切换单位类型，切换单价口径并重算金额 */
function onUnitTypeChange(idx, type) {
  const item = stockOutItems.value[idx]
  item.unitType = type
  item.outPrice = type === '1' ? (item.mainPrice || 0) : (item.snapshotSpecPrice || 0)
  item.outQuantity = 0
  calcStockOutAmount(idx)
}

/** 获取出库最大数量 */
function getStockOutMaxQty(item) {
  if (item.unitType === '1' && item.packQty > 1) {
    return Math.floor(item.pendingQuantity / item.packQty)
  }
  return item.pendingQuantity || 0
}

/** 计算出库金额 */
function calcStockOutAmount(idx) {
  const item = stockOutItems.value[idx]
  if (!item) return
  item.outAmount = (item.outQuantity * item.outPrice).toFixed(2)
}

/** 数量变化时重算金额（使用事件参数中的value，避免v-model异步更新导致读取旧值） */
function onQuantityChange(idx, e) {
  const item = stockOutItems.value[idx]
  if (!item) return
  const qty = Number(e?.value ?? item.outQuantity) || 0
  item.outAmount = (qty * item.outPrice).toFixed(2)
}

/** 提交出库 */
async function submitStockOut() {
  if (warehouseList.value.length === 0) {
    uni.showToast({ title: '您没有仓库权限，请联系管理员', icon: 'none' })
    return
  }
  if (!currentWarehouseId.value) {
    uni.showToast({ title: '请选择出库仓库', icon: 'none' })
    return
  }

  const items = stockOutItems.value
    .filter(item => item.outQuantity > 0)
    .map(item => ({
      itemId: item.itemId,           // 备货明细ID
      unitType: item.unitType,       // 单位类型
      originalQuantity: item.outQuantity  // 原始数量
    }))

  if (items.length === 0) {
    uni.showToast({ title: '请至少填写一项出库数量', icon: 'none' })
    return
  }

  // 先关闭抽屉，避免uni.showModal被抽屉遮挡
  stockOutOpen.value = false

  uni.showModal({
    title: '提示',
    content: '确认提交出库？',
    success: async (res) => {
      if (res.confirm) {
        try {
          uni.showLoading({ title: '提交中...' })
          await createStockOutFromPrepare({ prepareId: prepareId.value, items, warehouseId: currentWarehouseId.value })
          uni.showToast({ title: '出库成功', icon: 'success' })
          loadDetail()
        } catch (e) {
          console.error('出库失败:', e)
          uni.showToast({ title: '出库失败', icon: 'none' })
          // 出库失败，重新打开抽屉让用户修改
          stockOutOpen.value = true
        } finally {
          uni.hideLoading()
        }
      } else {
        // 取消确认，重新打开抽屉
        stockOutOpen.value = true
      }
    }
  })
}

/** 仓库选择确认 */
function onWarehouseConfirm(e) {
  const selected = e.value?.[0]
  if (selected && selected.value) {
    setCurrentWarehouse(selected.value)
  }
  showWarehousePicker.value = false
}

/** 首次进入标记（onShow 首次触发时不重复加载） */
let firstShow = true

onMounted(async () => {
  const pages = getCurrentPages()
  const options = pages[pages.length - 1].options || {}
  loadWarehouses()
  prepareId.value = options.id ? parseInt(options.id) : null

  uni.setNavigationBarTitle({ title: '备货详情' })

  await loadDetail()

  // 列表页入口：edit=1 自动打开编辑弹窗；audit=enterprise/finance 自动打开审核弹窗
  if (options.edit === '1') {
    if (canEdit.value) {
      openEditPopup()
    } else {
      uni.showToast({ title: '当前状态不可编辑', icon: 'none' })
    }
  } else if (options.audit === 'enterprise' || options.audit === 'finance') {
    if (options.audit === 'enterprise' && canEnterpriseAudit.value) {
      openAuditPopup('enterprise')
    } else if (options.audit === 'finance' && canFinanceAudit.value) {
      openAuditPopup('finance')
    } else {
      uni.showToast({ title: '当前状态不可审核', icon: 'none' })
    }
  }
})

/** 页面重新显示时刷新（从调整关联订单页返回） */
onShow(() => {
  if (firstShow) {
    firstShow = false
    return
  }
  loadDetail()
})
</script>

<style lang="scss" scoped>
page {
  background-color: #F5F7FA;
}

.detail-container {
  min-height: 100vh;
  padding: 24rpx;
  padding-bottom: 140rpx;
}

/* ========== 欠款警告 ========== */
.debt-warning {
  background: #FFF7E8;
  border: 1rpx solid #FFD591;
  border-radius: 12rpx;
  padding: 20rpx 24rpx;
  margin-bottom: 24rpx;
}

.debt-warning-header {
  display: flex;
  align-items: flex-start;
  gap: 10rpx;

  .u-icon {
    flex-shrink: 0;
    margin-top: 4rpx;
  }
}

.debt-warning-text {
  flex: 1;
  font-size: 24rpx;
  color: #FF7D00;
  line-height: 1.6;
}

.debt-action-btns {
  display: flex;
  gap: 12rpx;
  margin-top: 20rpx;
}

.debt-btn {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6rpx;
  height: 60rpx;
  background: #fff;
  border-radius: 8rpx;
  font-size: 22rpx;
  font-weight: 500;
  color: #4E5969;

  &:active {
    opacity: 0.8;
  }

  text {
    white-space: nowrap;
  }
}

/* ========== 备货基本信息卡片 ========== */
.prepare-info {
  background: #fff;
  border-radius: 12rpx;
  padding: 28rpx;
  margin-bottom: 24rpx;
}

.info-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24rpx;
  padding-bottom: 20rpx;
  border-bottom: 1rpx solid #F2F3F5;
}

.header-tags {
  display: flex;
  align-items: center;
  gap: 8rpx;
  flex-shrink: 0;
}

.prepare-no {
  font-size: 30rpx;
  font-weight: 600;
  color: #1D2129;
}

.status-tag {
  padding: 6rpx 18rpx;
  border-radius: 6rpx;
  font-size: 23rpx;
  font-weight: 500;

  &.status-pending { background: #FFF7E8; color: #FF7D00; }
  &.status-partial { background: #E8F0FE; color: #3D6DF7; }
  &.status-done { background: #E8FFEA; color: #00B42A; }
  &.status-plan { background: #F2F3F5; color: #86909C; }
  &.status-audit-wait { background: #FFF7E8; color: #FF7D00; }
  &.status-audit-done { background: #E8FFEA; color: #00B42A; }
}

.info-body {
  display: flex;
  flex-direction: column;
  gap: 10rpx;
}

.info-row {
  display: flex;
  align-items: center;
  gap: 10rpx;

  .u-icon {
    flex-shrink: 0;
  }
}

.label {
  font-size: 26rpx;
  color: #86909C;
  min-width: 80rpx;
}

.value {
  font-size: 27rpx;
  color: #1D2129;
  flex: 1;

  &.amount {
    color: #1D2129;
    font-weight: 600;
    font-size: 30rpx;
  }

  &.highlight {
    color: #FF6B35;
    font-weight: 500;
  }

  &.shipped {
    color: #3D6DF7;
  }

  &.pending {
    color: #FF7D00;
  }

  &.reject {
    color: #F53F3F;
    font-size: 25rpx;
  }
}

.reject-row {
  align-items: flex-start;

  .u-icon {
    margin-top: 4rpx;
  }

  .label {
    flex-shrink: 0;
  }
}

/* ========== Tab区域 ========== */
.tabs-section {
  background: #fff;
  border-radius: 12rpx;
  padding: 28rpx;
}

.tabs-header {
  display: flex;
  margin-bottom: 24rpx;
  border-bottom: 1rpx solid #F2F3F5;
}

.tab-item {
  flex: 1;
  text-align: center;
  padding-bottom: 16rpx;
  font-size: 28rpx;
  color: #86909C;
  position: relative;

  &.active {
    color: #3D6DF7;
    font-weight: 600;

    &::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 48rpx;
      height: 4rpx;
      background: #3D6DF7;
      border-radius: 2rpx;
    }
  }
}

.tab-content {
  min-height: 200rpx;
}

/* ========== 库存明细 ========== */
.item-list {
  display: flex;
  flex-direction: column;
  gap: 0;
}

.item-card {
  padding: 20rpx 0;
  border-bottom: 1rpx solid #F2F3F5;

  &:last-child {
    border-bottom: none;
  }
}

.item-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16rpx;

  .item-left {
    display: flex;
    align-items: baseline;
    gap: 12rpx;
    flex: 1;
  }

  .item-index {
    font-size: 26rpx;
    color: #86909C;
    font-weight: 500;
  }

  .item-name {
    font-size: 27rpx;
    color: #1D2129;
    font-weight: 500;
  }

  .item-code {
    font-size: 22rpx;
    color: #C9CDD4;
  }
}

.item-body {
  display: flex;
  flex-direction: column;
  gap: 12rpx;
}

.info-line {
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 25rpx;
  line-height: 1.6;

  .info-left {
    display: flex;
    align-items: center;
    gap: 8rpx;
    flex: 1;
  }

  .info-right {
    display: flex;
    align-items: center;
    gap: 8rpx;
    flex-shrink: 0;
    margin-left: auto;
  }

  .info-label {
    color: #86909C;
    white-space: nowrap;
    font-size: 24rpx;
  }

  .info-value {
    color: #4E5969;
    font-size: 25rpx;

    &.price {
      color: #1D2129;
      font-weight: 500;
    }

    &.amount {
      color: #FF6B35;
      font-weight: 600;
    }

    &.shipped {
      color: #3D6DF7;
      font-weight: 500;
    }

    &.pending {
      color: #FF7D00;
      font-weight: 500;
    }

    &.convert {
      color: #86909C;
      font-size: 23rpx;
    }

    &.actual-diff {
      color: #FF6B35;
      font-weight: 600;
    }

    &.adjust-reason {
      color: #86909C;
      font-size: 23rpx;
    }

    &.debt {
      color: #F53F3F;
    }

    &.reject {
      color: #F53F3F;
      font-weight: 500;
    }
  }
}

/* ========== 关联方案 ========== */
.plan-info-card {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
  padding: 20rpx;
  background: #F5F7FA;
  border-radius: 8rpx;

  .info-line {
    .info-value.amount {
      color: #FF6B35;
      font-weight: 600;
    }
  }
}

/* ========== 关联订单 ========== */
.order-list {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.order-card {
  padding: 20rpx;
  background: #F5F7FA;
  border-radius: 8rpx;
}

.order-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12rpx;

  .order-no {
    font-size: 27rpx;
    color: #1D2129;
    font-weight: 500;
  }
}

.order-status-tag {
  padding: 4rpx 14rpx;
  border-radius: 4rpx;
  font-size: 22rpx;
  font-weight: 500;

  &.status-0 { background: #FFF7E8; color: #FF7D00; }
  &.status-1 { background: #E8F0FE; color: #3D6DF7; }
  &.status-2 { background: #E8FFEA; color: #00B42A; }
  &.status-3 { background: #F2F3F5; color: #86909C; }
  &.status-returned { background: #FFECE8; color: #F53F3F; }
}

.order-body {
  .info-line {
    .info-value.amount {
      color: #FF6B35;
      font-weight: 600;
    }
  }
}

.order-items-expand {
  margin-top: 16rpx;
  padding: 16rpx 20rpx;
  background: #fff;
  border-radius: 8rpx;

  .expand-title {
    font-size: 24rpx;
    color: #1D2129;
    font-weight: 600;
    margin-bottom: 12rpx;
  }

  .expand-item {
    display: flex;
    align-items: center;
    gap: 16rpx;
    padding: 8rpx 0;
    font-size: 23rpx;

    .expand-name {
      flex: 1;
      color: #4E5969;
      min-width: 0;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .expand-qty {
      color: #86909C;
      flex-shrink: 0;
    }

    .expand-price {
      color: #86909C;
      flex-shrink: 0;
    }

    .expand-amount {
      color: #FF6B35;
      font-weight: 500;
      flex-shrink: 0;
    }
  }
}

.expand-toggle {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6rpx;
  margin-top: 16rpx;
  padding-top: 16rpx;
  border-top: 1rpx dashed #E5E6EB;

  text {
    font-size: 24rpx;
    color: #3D6DF7;
  }
}

/* ========== 底部操作按钮 ========== */
.bottom-bar {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  padding: 20rpx 32rpx;
  padding-bottom: calc(20rpx + env(safe-area-inset-bottom));
  background: #fff;
  box-shadow: 0 -2rpx 12rpx rgba(0, 0, 0, 0.06);
  z-index: 10;
  display: flex;
  flex-wrap: wrap;
  gap: 16rpx 20rpx;

  .u-button {
    flex: 1;
    min-width: 200rpx;
  }
}

/* ========== 出库弹窗 ========== */
.stock-out-popup {
  height: 80vh;
  display: flex;
  flex-direction: column;
  box-sizing: border-box;
}

.popup-title-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 28rpx 44rpx 20rpx;

  .popup-title {
    font-size: 32rpx;
    font-weight: 600;
    color: #1D2129;
  }
}

.warehouse-selector-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20rpx 44rpx;
  border-bottom: 1rpx solid #f0f0f0;

  .warehouse-label {
    font-size: 28rpx;
    font-weight: 500;
    color: #1D2129;
    flex-shrink: 0;
  }

  .warehouse-value-wrap {
    display: flex;
    align-items: center;
    gap: 8rpx;
  }

  .warehouse-name {
    font-size: 28rpx;
    color: #3D6DF7;
  }

  .warehouse-placeholder {
    font-size: 28rpx;
    color: #C9CDD4;
  }
}

.stock-out-scroll {
  flex: 1;
  min-height: 0;
  overflow: hidden;
  padding: 0;
}

.stock-out-scroll-inner {
  padding: 0 32rpx;
}

.stock-out-item {
  background: #FAFBFC;
  border-radius: 12rpx;
  padding: 24rpx;
  margin-bottom: 16rpx;
  flex-shrink: 0;

  &:last-child {
    margin-bottom: 0;
  }
}

.stock-out-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8rpx;

  .stock-out-name {
    font-size: 28rpx;
    font-weight: 500;
    color: #1D2129;
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    word-break: break-all;
  }

  .stock-out-pending {
    font-size: 24rpx;
    color: #00B42A;
    flex-shrink: 0;
    margin-left: 16rpx;
    white-space: nowrap;
    background: #E8FFEA;
    padding: 4rpx 12rpx;
    border-radius: 4rpx;
  }
}

.stock-out-convert {
  font-size: 23rpx;
  color: #86909C;
  margin-bottom: 16rpx;
}

.stock-out-form {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.form-row {
  display: flex;
  align-items: center;
  gap: 16rpx;
  min-width: 0;

  .form-label {
    font-size: 26rpx;
    color: #86909C;
    min-width: 100rpx;
    flex-shrink: 0;
  }

  .form-value {
    font-size: 26rpx;
    color: #1D2129;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;

    &.amount {
      color: #FF6B35;
      font-weight: 600;
    }

    &.price {
      color: #4E5969;
    }
  }
}

.unit-type-btns {
  display: flex;
  gap: 12rpx;
  flex-wrap: wrap;
}

.unit-btn {
  padding: 10rpx 20rpx;
  background: #F5F7FA;
  border-radius: 6rpx;
  font-size: 24rpx;
  color: #4E5969;
  border: 2rpx solid transparent;

  &.active {
    background: #E8F0FE;
    color: #3D6DF7;
    border-color: #3D6DF7;
  }
}

.qty-input-wrap {
  display: flex;
  align-items: center;
  gap: 8rpx;
  flex: 1;
  min-width: 0;

  .qty-unit {
    font-size: 24rpx;
    color: #86909C;
    flex-shrink: 0;
  }
}

.stock-out-summary {
  padding: 20rpx 44rpx;
  font-size: 26rpx;
  color: #4E5969;
  border-top: 1rpx solid #F2F3F5;

  .summary-value {
    font-weight: 600;
    color: #1D2129;
  }
}

.stock-out-actions {
  display: flex;
  gap: 20rpx;
  padding: 20rpx 44rpx;
  padding-bottom: calc(20rpx + env(safe-area-inset-bottom));

  .u-button {
    flex: 1;
  }
}

/* ========== 编辑备货货品弹窗 ========== */
.edit-popup {
  height: 80vh;
  display: flex;
  flex-direction: column;
  box-sizing: border-box;
}

.edit-tip {
  display: flex;
  align-items: flex-start;
  gap: 10rpx;
  margin: 0 32rpx 20rpx;
  padding: 16rpx 20rpx;
  background: #E8F0FE;
  border-radius: 8rpx;

  text {
    flex: 1;
    font-size: 23rpx;
    color: #3D6DF7;
    line-height: 1.6;
  }
}

.edit-scroll {
  flex: 1;
  min-height: 0;
  overflow: hidden;
}

.edit-scroll-inner {
  padding: 0 32rpx;
}

.edit-item {
  background: #FAFBFC;
  border-radius: 12rpx;
  padding: 24rpx;
  margin-bottom: 16rpx;

  &:last-child {
    margin-bottom: 0;
  }
}

.edit-item-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16rpx;

  .edit-item-name {
    font-size: 28rpx;
    font-weight: 500;
    color: #1D2129;
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .edit-item-convert {
    font-size: 23rpx;
    color: #86909C;
    flex-shrink: 0;
    margin-left: 16rpx;
  }
}

.edit-item-body {
  display: flex;
  flex-direction: column;
  gap: 16rpx;
}

.edit-form-row {
  display: flex;
  align-items: center;
  gap: 16rpx;
  min-width: 0;

  .edit-form-label {
    font-size: 26rpx;
    color: #86909C;
    flex-shrink: 0;
  }

  .edit-form-value {
    font-size: 26rpx;
    color: #4E5969;

    &.price {
      color: #1D2129;
      font-weight: 500;
    }
  }
}

.edit-qty-wrap {
  display: flex;
  align-items: center;
  gap: 8rpx;
  flex: 1;
  min-width: 0;

  .edit-diff-text {
    flex-shrink: 0;
    font-size: 23rpx;
    color: #F53F3F;
    font-weight: 500;
  }
}

.edit-reason-input {
  flex: 1;
  min-width: 0;
  height: 64rpx;
  padding: 0 20rpx;
  background: #F5F7FA;
  border-radius: 8rpx;
  font-size: 25rpx;
  color: #1D2129;
}

.edit-reason-placeholder {
  color: #C9CDD4;
  font-size: 25rpx;
}

.edit-actions {
  display: flex;
  gap: 16rpx;
  padding: 20rpx 32rpx;
  padding-bottom: calc(20rpx + env(safe-area-inset-bottom));

  .u-button {
    flex: 1;
    min-width: 0;
  }
}

/* ========== 审核弹窗 ========== */
.audit-popup {
  width: 620rpx;
  padding: 40rpx 32rpx 32rpx;
}

.audit-title {
  font-size: 32rpx;
  font-weight: 600;
  color: #1D2129;
  text-align: center;
  margin-bottom: 12rpx;
}

.audit-no {
  font-size: 24rpx;
  color: #86909C;
  text-align: center;
  margin-bottom: 32rpx;
}

.audit-form {
  display: flex;
  flex-direction: column;
  gap: 28rpx;
}

.audit-row {
  display: flex;
  align-items: center;
  gap: 24rpx;
}

.audit-label {
  font-size: 27rpx;
  color: #1D2129;
  font-weight: 500;
  flex-shrink: 0;
}

.required {
  color: #F53F3F;
  margin-right: 4rpx;
}

.audit-options {
  display: flex;
  gap: 16rpx;
  flex: 1;
}

.audit-option {
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  height: 68rpx;
  background: #F5F7FA;
  border-radius: 8rpx;
  font-size: 26rpx;
  color: #4E5969;
  border: 2rpx solid transparent;

  &.active {
    background: #E8F0FE;
    color: #3D6DF7;
    border-color: #3D6DF7;
    font-weight: 500;
  }

  &.reject.active {
    background: #FFECE8;
    color: #F53F3F;
    border-color: #F53F3F;
  }
}

.audit-reason {
  width: 100%;
  height: 160rpx;
  padding: 16rpx 20rpx;
  background: #F5F7FA;
  border-radius: 8rpx;
  font-size: 25rpx;
  color: #1D2129;
  box-sizing: border-box;
}

.audit-actions {
  display: flex;
  gap: 20rpx;
  margin-top: 36rpx;

  .u-button {
    flex: 1;
  }
}
</style>
