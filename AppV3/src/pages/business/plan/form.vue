<template>
  <view class="form-container">
    <view class="form-section">
      <view v-if="isOrderPlan" class="form-tabs">
        <view class="form-tab" :class="{ active: formTab === 'base' }" @click="formTab = 'base'">基本信息</view>
        <view class="form-tab" :class="{ active: formTab === 'items' }" @click="formTab = 'items'">预出货货品 {{ preShipItems.length }}</view>
      </view>
      <view v-else class="section-title">基本信息</view>

      <view v-show="!isOrderPlan || formTab === 'base'">

      <view class="form-field" @click="mode !== 'view' && (showEnterprisePicker = true)">
        <view class="field-input-box" :class="{ 'field-readonly': mode === 'view' }">
          <u-icon name="home-fill" size="18" color="#86909C"></u-icon>
          <input class="field-input" :value="form.enterpriseName" placeholder="* 选择企业" placeholder-class="field-placeholder" disabled :disabledColor="'#fff'" />
          <u-icon v-if="mode !== 'view' && !form.enterpriseId" name="arrow-right" size="14" color="#C9CDD4"></u-icon>
        </view>
      </view>

      <view class="form-field">
        <view class="field-input-box">
          <u-icon name="file-text" size="18" color="#86909C"></u-icon>
          <input class="field-input" type="text" v-model="form.planName" @input="onPlanNameChange" placeholder="* 方案名称" placeholder-class="field-placeholder" :disabled="mode === 'view'" :disabledColor="'#fff'" />
        </view>
      </view>

      <view class="form-row" v-if="!isOrderPlan">
        <view class="form-field half-width">
          <view class="field-input-box">
            <u-icon name="share" size="16" color="#86909C"></u-icon>
            <input class="field-input" type="digit" v-model="form.commissionRate" placeholder="回款比例(%)" placeholder-class="field-placeholder" :disabled="mode === 'view'" :disabledColor="'#fff'" />
          </view>
        </view>
        <view class="form-field half-width">
          <view class="field-input-box">
            <u-icon name="rmb-circle" size="16" color="#86909C"></u-icon>
            <input class="field-input" type="digit" v-model="form.planAmount" placeholder="* 方案金额" placeholder-class="field-placeholder" :disabled="mode === 'view'" :disabledColor="'#fff'" />
          </view>
        </view>
      </view>

      <view class="form-row" v-if="!isOrderPlan">
        <view class="form-field half-width">
          <view class="field-input-box">
            <u-icon name="gift" size="16" color="#86909C"></u-icon>
            <input class="field-input" type="digit" v-model="form.giftAmount" placeholder="* 配赠金额" placeholder-class="field-placeholder" :disabled="mode === 'view'" :disabledColor="'#fff'" @input="onGiftAmountChange" />
          </view>
        </view>
        <view class="form-field half-width">
          <view class="field-input-box">
            <u-icon name="bag" size="16" color="#86909C"></u-icon>
            <input v-if="canAdjustAmount && mode !== 'view'" class="field-input" type="digit" v-model="form.remainingAmount" placeholder="剩余金额" placeholder-class="field-placeholder" @input="remainingManuallyModified = true" />
            <input v-else class="field-input" :value="'剩余: ' + formatAmount(form.remainingAmount)" placeholder="剩余金额" placeholder-class="field-placeholder" disabled :disabledColor="'#fff'" />
          </view>
        </view>
      </view>
      <view class="form-field" v-if="remainingManuallyModified && mode !== 'view'">
        <view class="field-input-box">
          <u-icon name="edit-pen" size="16" color="#86909C"></u-icon>
          <input class="field-input" v-model="form.adjustReason" placeholder="*调整剩余金额原因（写入审核备注留痕）" placeholder-class="field-placeholder" />
        </view>
      </view>

      <view v-if="isOrderPlan && mode !== 'view'" class="form-field" @click="showOrderPicker = true">
        <view class="field-input-box order-select-box">
          <u-icon name="list" size="18" color="#86909C"></u-icon>
          <text class="order-select-text" :class="{ 'placeholder': selectedOrders.length === 0 }">
            {{ selectedOrders.length > 0 ? ('已选 ' + selectedOrders.length + ' 单 / 合计 ¥' + selectedOrdersTotal.toFixed(2)) : '* 选择销售订单（方案金额自动合计）' }}
          </text>
          <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
        </view>
      </view>

      <!-- 订单方案：回款比例（仅登记选填）+ 配货金额（自由填写，默认=预出货明细金额合计）+ 订单实付总额（仅展示） -->
      <view class="form-row" v-if="isOrderPlan">
        <view class="form-field half-width">
          <view class="field-input-box">
            <u-icon name="share" size="16" color="#86909C"></u-icon>
            <input class="field-input" type="digit" v-model="form.commissionRate" placeholder="回款比例(%)(选填)" placeholder-class="field-placeholder" :disabled="mode === 'view'" :disabledColor="'#fff'" />
          </view>
        </view>
        <view class="form-field half-width">
          <view class="field-input-box">
            <u-icon name="rmb-circle" size="16" color="#86909C"></u-icon>
            <input class="field-input" type="digit" v-model="form.giftAmount" placeholder="* 配货金额" placeholder-class="field-placeholder" :disabled="mode === 'view'" :disabledColor="'#fff'" @input="onOrderGiftAmountChange" />
          </view>
        </view>
      </view>
      <view v-if="isOrderPlan" class="form-field" @click="mode !== 'view' && (showOrderPicker = true)">
        <view class="field-input-box">
          <u-icon name="bag" size="16" color="#86909C"></u-icon>
          <input class="field-input" :value="'订单实付总额: ¥' + formatAmount(orderPaidTotalDisplay)" placeholder="订单实付总额" placeholder-class="field-placeholder" disabled :disabledColor="'#fff'" />
        </view>
      </view>
      <view v-if="isOrderPlan" class="section-tip">配货金额默认=订单实付合计，可手动调整，货品货值合计与货品实付的差额为让利（驻店/服务卡额度进操作消耗）；出货按实付分摊单价扣减配货额度，方案外货品按货值扣减；让利仅展示，不占额度</view>

      <view v-if="isOrderPlan && selectedOrders.length > 0" class="selected-orders">
        <view v-for="o in selectedOrders" :key="o.orderId" class="selected-order-item">
          <view class="so-row" @click="toggleOrderExpand(o)">
            <text class="so-no">{{ o.orderNo }}</text>
            <text v-if="o._locked" class="so-refund-tag">退单</text>
            <text class="so-name">{{ o.customerName }}</text>
            <text class="so-amount">¥{{ formatAmount(o.dealAmount ?? o.orderAmount ?? 0) }}</text>
            <u-icon :name="expandedOrderId === o.orderId ? 'arrow-up' : 'arrow-down'" size="13" color="#86909C"></u-icon>
          </view>
          <view v-if="expandedOrderId === o.orderId" class="so-detail">
            <view v-if="!o._items" class="so-detail-row"><text class="sdr-name">加载中…</text></view>
            <template v-else>
              <view v-if="o._items.length === 0" class="so-detail-row"><text class="sdr-name">暂无成交明细</text></view>
              <view v-for="(it, i) in o._items" :key="i" class="so-detail-row">
                <text class="sdr-name">{{ it.productName || it.itemName || '-' }}</text>
                <text class="sdr-qty">{{ it.quantity || it.count || 0 }}次</text>
                <text class="sdr-amount">¥{{ formatAmount(it.amount ?? it.totalAmount ?? (Number(it.quantity || 0) * Number(it.salePrice || it.unitPrice || 0))) }}</text>
              </view>
            </template>
          </view>
        </view>
      </view>
      </view>

      <view v-if="isOrderPlan" v-show="formTab === 'items'" class="pre-ship-section">
        <view class="pre-ship-header">
          <view class="pre-ship-header-main">
            <text class="pre-ship-count">已选 {{ preShipCheckedCount }} 种</text>
            <view class="pre-ship-actions">
              <view v-if="mode !== 'view'" class="psi-add" @click="addPreShipProduct">
                <u-icon name="plus" size="12" color="#3D6DF7"></u-icon>
                <text>添加货品</text>
              </view>
            </view>
          </view>
          <text class="pre-ship-sub">货值 ¥{{ formatAmount(preShipCheckedTotal) }} · 货品让利 ¥{{ formatAmount(preShipCheckedTotal - goodsPaidTotal) }}</text>
        </view>
        <view v-for="(row, idx) in preShipItems" :key="row.productId" class="pre-ship-item" :class="{ unchecked: !row._checked }">
          <view class="psi-check" @click="row._checked = !row._checked">
            <u-icon :name="row._checked ? 'checkbox-mark' : ''" size="18" :color="row._checked ? '#3D6DF7' : '#C9CDD4'"></u-icon>
          </view>
          <view class="psi-body">
            <view class="psi-head">
              <text class="psi-name">{{ row.productName }}</text>
              <view class="psi-del" @click="preShipItems.splice(idx, 1)">
                <u-icon name="close" size="13" color="#86909C"></u-icon>
              </view>
            </view>
            <text class="psi-spec">{{ preShipSpecText(row) }} · ¥{{ formatAmount(row.salePrice) }}</text>
            <view class="psi-panel" v-if="row._checked">
              <view class="psi-unit-tabs">
                <view class="unit-tab" :class="{ active: row.unitType === '1' }" @click="setPreShipUnit(idx, '1')">主单位 · 整</view>
                <view class="unit-tab" :class="{ active: row.unitType === '2' }" @click="setPreShipUnit(idx, '2')">副单位 · 拆</view>
              </view>
              <view class="psi-line">
                <text class="psi-line-label">数量</text>
                <view class="psi-qty">
                  <view class="qty-btn" @click="adjustPreShipQty(idx, -1)">−</view>
                  <text class="qty-value">{{ row.quantity }}</text>
                  <view class="qty-btn" @click="adjustPreShipQty(idx, 1)">+</view>
                </view>
              </view>
              <view class="psi-line">
                <text class="psi-line-label">小计</text>
                <text class="psi-amount">¥{{ formatAmount(Number(row.quantity) * Number(row.salePrice)) }}</text>
              </view>
              <view class="psi-line" v-if="Number(row.diffQty) > 0">
                <text class="summary-warning">按成交次数应配 {{ row.qtySub }}{{ row.specLabel }}，卡项整套配 {{ row.definedQty }}，零头 {{ row.diffQty }} 需拆套/补货，可手工调整数量</text>
              </view>
            </view>
          </view>
        </view>
      </view>

      <view v-show="!isOrderPlan || formTab === 'base'">
      <view class="form-row">
        <view class="form-field half-width" @click="mode !== 'view' && (effectiveDatePickerModel = Date.now(), showEffectivePicker = true)">
          <view class="field-input-box">
            <u-icon name="calendar" size="16" color="#86909C"></u-icon>
            <input class="field-input" :value="form.effectiveDate" placeholder="生效日期" placeholder-class="field-placeholder" disabled :disabledColor="'#fff'" />
            <u-icon v-if="mode !== 'view'" name="arrow-right" size="14" color="#C9CDD4"></u-icon>
          </view>
        </view>
        <view class="form-field half-width" @click="mode !== 'view' && (expiryDatePickerModel = Date.now(), showExpiryPicker = true)">
          <view class="field-input-box">
            <u-icon name="calendar" size="16" color="#86909C"></u-icon>
            <input class="field-input" :value="form.expiryDate" placeholder="失效日期" placeholder-class="field-placeholder" disabled :disabledColor="'#fff'" />
            <u-icon v-if="mode !== 'view'" name="arrow-right" size="14" color="#C9CDD4"></u-icon>
          </view>
        </view>
      </view>

      <view class="form-field">
        <view class="field-textarea-box">
          <view class="textarea-prefix"><u-icon name="edit-pen" size="18" color="#86909C"></u-icon><text class="prefix-text">备注</text></view>
          <textarea class="field-textarea" v-model="form.remark" placeholder="请输入备注信息" placeholder-class="field-placeholder" :maxlength="500" auto-height :disabled="mode === 'view'"></textarea>
        </view>
      </view>
      </view>
    </view>

    <view class="form-section" v-if="!isOrderPlan">
      <view class="section-header">
        <view class="section-title">配赠明细</view>
        <view v-if="mode !== 'view'" class="add-item-btn" @click="addItem">
          <u-icon name="plus" size="14" color="#3D6DF7"></u-icon>
          <text>添加</text>
        </view>
      </view>
      <view class="section-tip">配赠明细的货品支持分批出货，单次出货数量不能超过明细剩余可出数量，累计出货总金额不超过配赠金额</view>

      <view v-if="form.items.length > 0" class="items-list">
        <view v-for="(item, index) in form.items" :key="index" class="item-card">
          <view class="item-header">
            <text class="item-name">{{ item.productName || '未选择货品' }}</text>
            <view v-if="mode !== 'view'" class="item-actions">
              <view class="action-btn" @click="editItem(index)"><u-icon name="edit-pen" size="14" color="#3D6DF7"></u-icon></view>
              <view class="action-btn" @click="removeItem(index)"><u-icon name="trash" size="14" color="#F53F3F"></u-icon></view>
            </view>
          </view>
          <view class="item-body">
            <view class="item-info-row">
              <text class="item-label">供货商</text>
              <text class="item-value">{{ item.supplierName || '-' }}</text>
            </view>
            <view class="item-info-row">
              <text class="item-label">单位</text>
              <text class="item-value">{{ item.unitType === '1' ? '主单位整' : '副单位拆' }}</text>
              <text class="item-label" style="margin-left: 20rpx;">数量</text>
              <text class="item-value">{{ formatItemQty(item) }}{{ itemUnitText(item) }}</text>
            </view>
            <view class="item-info-row">
              <text class="item-label">单价</text>
              <text class="item-value price">¥{{ formatAmount(item.salePrice) }}</text>
              <text class="item-label" style="margin-left: 20rpx;">金额</text>
              <text class="item-value price">¥{{ formatAmount(item.amount) }}</text>
            </view>
          </view>
        </view>
      </view>
      <view v-if="form.items.length > 0" class="items-summary">
        <view class="summary-row">
          <text class="summary-label">明细总金额</text>
          <text class="summary-value" :class="{ 'amount-warning': itemsTotalAmount > parseFloat(form.giftAmount) }">¥{{ formatAmount(itemsTotalAmount) }}</text>
        </view>
        <view class="summary-row" v-if="itemsTotalAmount > parseFloat(form.giftAmount || 0)">
          <text class="summary-warning">明细总金额超过配赠金额</text>
        </view>
      </view>
      <view v-else class="empty-items">
        <text class="empty-text">暂无配赠明细</text>
      </view>
    </view>

    <u-popup :show="showEnterprisePicker" mode="bottom" round="16" @close="showEnterprisePicker = false">
      <view class="picker-content">
        <view class="picker-header">
          <text class="picker-title">选择企业</text>
          <view class="picker-close" @click="showEnterprisePicker = false"><u-icon name="close" size="20" color="#86909C"></u-icon></view>
        </view>
        <view class="picker-search">
          <u-icon name="search" size="14" color="#86909C"></u-icon>
          <input class="picker-search-input" type="text" v-model="enterpriseKeyword" placeholder="搜索企业名称" placeholder-class="search-placeholder" @input="onEnterpriseSearch" />
        </view>
        <scroll-view scroll-y class="picker-list" :style="{ height: '400rpx' }">
          <view v-for="item in filteredEnterprises" :key="item.enterpriseId" class="picker-item" :class="{ active: form.enterpriseId === item.enterpriseId }" @click="selectEnterprise(item)">
            <text class="picker-item-text">{{ item.enterpriseName }}</text>
            <view class="picker-item-status" :class="item.status === '0' ? 'active' : ''">{{ item.status === '0' ? '合作中' : '已停止' }}</view>
          </view>
          <u-empty v-if="filteredEnterprises.length === 0" mode="search" text="未找到企业" :marginTop="40"></u-empty>
        </scroll-view>
      </view>
    </u-popup>

    <u-popup :show="showOrderPicker" mode="bottom" round="16" @close="showOrderPicker = false">
      <view class="picker-content">
        <view class="picker-header">
          <text class="picker-title">选择销售订单（已选 {{ selectedOrders.length }} 单）</text>
          <view class="picker-close" @click="showOrderPicker = false"><u-icon name="close" size="20" color="#86909C"></u-icon></view>
        </view>
        <view class="picker-search-row">
          <view class="picker-search">
            <u-icon name="search" size="14" color="#86909C"></u-icon>
            <input class="picker-search-input" type="text" v-model="orderKeyword" placeholder="搜索订单编号/客户姓名/门店" placeholder-class="search-placeholder" @confirm="loadOrdersForPlan" />
          </view>
          <view class="picker-select-all" :class="{ checked: allOrdersSelected }" @click="toggleAllOrders">{{ allOrdersSelected ? '取消全选' : '全选' }}</view>
        </view>
        <scroll-view scroll-y class="picker-list" :style="{ height: '500rpx' }">
          <view v-for="o in orderList" :key="o.orderId" class="order-picker-wrap">
            <view class="picker-item order-picker-item" :class="{ active: isOrderSelected(o.orderId), refunded: isOrderRefunded(o) }" @click="toggleOrder(o)">
              <view class="order-item-main">
                <view class="order-item-no-row">
                  <text class="order-item-no">{{ o.orderNo }}</text>
                  <text v-if="isOrderRefunded(o)" class="order-item-refund-tag">退单</text>
                </view>
                <text class="order-item-customer">{{ o.customerName }} · {{ o.storeName }}</text>
              </view>
              <text class="order-item-amount">¥{{ formatAmount(o.dealAmount) }}</text>
              <view class="order-item-arrow" @click.stop="toggleOrderExpand(o)">
                <u-icon :name="expandedOrderId === o.orderId ? 'arrow-up' : 'arrow-down'" size="13" color="#86909C"></u-icon>
              </view>
            </view>
            <view v-if="expandedOrderId === o.orderId" class="od-detail">
              <view v-if="!o._items" class="od-row"><text class="od-name">加载中…</text></view>
              <template v-else>
                <view v-if="o._items.length === 0" class="od-row"><text class="od-name">暂无成交明细</text></view>
                <template v-else>
                  <view class="od-row od-head">
                    <text class="od-name">卡项</text>
                    <text class="od-price">单次价</text>
                    <text class="od-qty">次数</text>
                    <text class="od-paid">实付</text>
                  </view>
                  <view v-for="(it, i) in o._items" :key="i" class="od-row">
                    <text class="od-name">{{ it.productName || it.itemName || '-' }}</text>
                    <text class="od-price">¥{{ formatAmount(orderItemUnitPrice(it)) }}</text>
                    <text class="od-qty">{{ it.quantity || it.count || 0 }}次</text>
                    <text class="od-paid">¥{{ formatAmount(it.paidAmount ?? it.paid_amount ?? 0) }}</text>
                  </view>
                </template>
              </template>
            </view>
          </view>
          <u-empty v-if="orderList.length === 0" mode="search" text="该企业暂无可选订单（需财务审核通过且未被占用）" :marginTop="40"></u-empty>
        </scroll-view>
        <view class="popup-actions">
          <u-button type="primary" text="确 定" @click="confirmOrderSelect"></u-button>
        </view>
      </view>
    </u-popup>

    <u-popup :show="showItemForm" mode="bottom" round="16" @close="showItemForm = false">
      <view class="picker-content">
        <view class="picker-header">
          <text class="picker-title">{{ editingItemIndex >= 0 ? '编辑明细' : '添加明细' }}</text>
          <view class="picker-close" @click="showItemForm = false"><u-icon name="close" size="20" color="#86909C"></u-icon></view>
        </view>
        <view class="item-form-content">
          <view class="form-field" @click="searchProductKeyword = ''; showProductPicker = true">
            <view class="field-input-box">
              <u-icon name="list" size="18" color="#86909C"></u-icon>
              <input class="field-input" :value="itemForm.productName" placeholder="* 选择货品" placeholder-class="field-placeholder" disabled :disabledColor="'#fff'" />
              <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
            </view>
          </view>
          <view class="form-field" @click="showUnitTypePicker = true">
            <view class="field-input-box">
              <u-icon name="grid" size="18" color="#86909C"></u-icon>
              <input class="field-input" :value="itemForm.unitType === '1' ? '主单位整' : '副单位拆'" placeholder="单位类型" placeholder-class="field-placeholder" disabled :disabledColor="'#fff'" />
              <u-icon name="arrow-right" size="14" color="#C9CDD4"></u-icon>
            </view>
          </view>
          <view class="form-row">
            <view class="form-field half-width">
              <view class="field-input-box">
                <u-icon name="minus-circle" size="16" color="#86909C"></u-icon>
                <input class="field-input" type="number" v-model.number="itemForm.quantity" placeholder="数量" placeholder-class="field-placeholder" @input="calcItemAmount" />
              </view>
            </view>
            <view class="form-field half-width">
              <view class="field-input-box">
                <u-icon name="rmb-circle" size="16" color="#86909C"></u-icon>
                <input class="field-input" type="digit" v-model="itemForm.salePrice" placeholder="单价" placeholder-class="field-placeholder" @input="calcItemAmount" />
              </view>
            </view>
          </view>
          <view class="item-amount-row">
            <text class="item-amount-label">总金额</text>
            <text class="item-amount-value">¥{{ formatAmount(itemForm.amount) }}</text>
          </view>
        </view>
        <view class="picker-actions">
          <u-button type="info" plain text="取消" @click="showItemForm = false"></u-button>
          <u-button type="primary" text="确定" @click="confirmItem"></u-button>
        </view>
      </view>
    </u-popup>

    <u-popup :show="showProductPicker" mode="bottom" round="16" @close="showProductPicker = false">
      <view class="picker-content">
        <view class="picker-header">
          <text class="picker-title">选择货品</text>
          <view class="picker-close" @click="showProductPicker = false"><u-icon name="close" size="20" color="#86909C"></u-icon></view>
        </view>
        <view class="picker-search">
          <u-icon name="search" size="14" color="#86909C"></u-icon>
          <input class="picker-search-input" type="text" v-model="searchProductKeyword" placeholder="搜索货品名称" placeholder-class="search-placeholder" @input="onProductSearch" />
        </view>
        <scroll-view scroll-y class="picker-list" :style="{ height: '400rpx' }">
          <view v-for="p in productOptions" :key="p.productId" class="picker-item" :class="{ active: itemForm.productId === p.productId }" @click="selectProduct(p)">
            <text class="picker-item-text">{{ p.productName }}</text>
            <text class="picker-item-price">¥{{ formatAmount(p.salePrice) }}</text>
          </view>
          <u-empty v-if="productOptions.length === 0" mode="search" text="未找到货品" :marginTop="40"></u-empty>
        </scroll-view>
      </view>
    </u-popup>

    <u-picker :show="showUnitTypePicker" :columns="[[{ label: '主单位整', value: '1' }, { label: '副单位拆', value: '2' }]]" keyName="label" title="选择单位类型" @confirm="onUnitTypeConfirm" @cancel="showUnitTypePicker = false" @close="showUnitTypePicker = false"></u-picker>

    <u-datetime-picker :show="showEffectivePicker" mode="date" v-model="effectiveDatePickerModel" @confirm="onEffectiveDateConfirm" @cancel="showEffectivePicker = false" @close="showEffectivePicker = false"></u-datetime-picker>
    <u-datetime-picker :show="showExpiryPicker" mode="date" v-model="expiryDatePickerModel" @confirm="onExpiryDateConfirm" @cancel="showExpiryPicker = false" @close="showExpiryPicker = false"></u-datetime-picker>

    <view class="form-actions" v-if="mode !== 'view'">
      <u-button text="取消" :custom-style="btnGhostStyle" @click="goBack"></u-button>
      <u-button type="primary" text="保存" :loading="submitting" :custom-style="btnPrimaryStyle" @click="submitForm"></u-button>
    </view>

    <view class="form-actions" v-else>
      <u-button v-if="checkPermi('business:plan:edit')" type="primary" text="编辑" :custom-style="btnPrimaryStyle" @click="goEdit"></u-button>
    </view>
  </view>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch, nextTick } from 'vue'
import { listPlan, listEnterprise, getPlan, addPlan, updatePlan, submitAuditPlan, listOrdersForPlan, orderItemsForPlan } from '@/api/business/plan'
import { getSalesOrder } from '@/api/business/salesOrder'
import { listProduct } from '@/api/wms/product'
import { useDictStore } from '@/store/modules/dict'
import { checkPermi } from '@/utils/permission'

const submitting = ref(false)
const mode = ref('add')
const planId = ref(null)

const showEnterprisePicker = ref(false)
const showItemForm = ref(false)
const showProductPicker = ref(false)
const showUnitTypePicker = ref(false)

// ============ 订单方案（mode='order'）选单相关 ============
const showOrderPicker = ref(false)
const orderKeyword = ref('')
const orderList = ref([])
const orderLoading = ref(false)
const selectedOrders = ref([])

const selectedOrdersTotal = computed(() => {
  return selectedOrders.value.reduce((sum, o) => sum + (parseFloat(o.dealAmount) || 0), 0)
})

// 已选订单实付合计（统一实付口径：默认配货金额）
const selectedOrdersPaidTotal = computed(() => {
  return selectedOrders.value.reduce((sum, o) => sum + (parseFloat(o.paidAmount) || 0), 0)
})

function isOrderSelected(orderId) {
  return selectedOrders.value.some(o => String(o.orderId) === String(orderId))
}

function isOrderRefunded(o) {
  return String(o.refundFlag ?? o.refund_flag ?? '0') === '1'
}

function toggleOrder(order) {
  // 已退款/退单中订单：已选中的锁定保留（平账基准，打"退单"tag 不可取消），未选中的不可新加入
  if (isOrderRefunded(order)) {
    uni.$u.toast(isOrderSelected(order.orderId) ? '已退款订单锁定保留，不可取消' : '该订单已退款/退单中，不可加入订单方案')
    return
  }
  const idx = selectedOrders.value.findIndex(o => String(o.orderId) === String(order.orderId))
  if (idx >= 0) {
    selectedOrders.value.splice(idx, 1)
  } else {
    selectedOrders.value.push(order)
  }
}

// 基本信息 / 预出货货品 分页（订单方案）
const formTab = ref('base')
// 已选订单展开成交明细（懒加载）
const expandedOrderId = ref(null)
async function toggleOrderExpand(o) {
  if (expandedOrderId.value === o.orderId) {
    expandedOrderId.value = null
    return
  }
  expandedOrderId.value = o.orderId
  if (!o._items) {
    o._items = null // 占位：加载中
    try {
      const res = await getSalesOrder(o.orderId)
      const d = res.data || {}
      o._items = d.items || d.orderItems || []
    } catch (e) {
      o._items = []
    }
  }
}

// 成交明细单次价：优先取后端存值（成交金额÷次数），兼容旧字段折算
function orderItemUnitPrice(it) {
  const up = Number(it.unitPrice ?? it.unit_price ?? 0)
  if (up > 0) return up
  const qty = Number(it.quantity || it.count || 0)
  const amt = Number(it.dealAmount ?? it.deal_amount ?? it.amount ?? it.totalAmount ?? 0)
  return qty > 0 ? Math.round(amt / qty * 100) / 100 : 0
}

// 全选/取消全选当前搜索结果中的订单
const allOrdersSelected = computed(() => {
  const selectable = orderList.value.filter(o => !isOrderRefunded(o))
  return selectable.length > 0 && selectable.every(o => isOrderSelected(o.orderId))
})
function toggleAllOrders() {
  if (allOrdersSelected.value) {
    const ids = new Set(orderList.value.map(o => String(o.orderId)))
    // 清空不波及已退款锁定行（平账基准，必须保留）
    selectedOrders.value = selectedOrders.value.filter(o => !ids.has(String(o.orderId)) || o._locked)
  } else {
    orderList.value.forEach(o => { if (!isOrderSelected(o.orderId) && !isOrderRefunded(o)) selectedOrders.value.push(o) })
  }
}

// ============ 预出货货品（订单品项→货品展开，可勾选/调整数量） ============
const preShipItems = ref([])
const preShipCheckedCount = computed(() => preShipItems.value.filter(r => r._checked).length)
// 剩余金额手工调整（需 business:plan:adjustAmount 权限，改动时必填调整原因）
const canAdjustAmount = computed(() => checkPermi('business:plan:adjustAmount'))
const remainingManuallyModified = ref(false)
// 预出货货品添加模式（复用货品选择弹窗）
const preShipPickerMode = ref(false)

function addPreShipProduct() {
  preShipPickerMode.value = true
  loadProducts('')
  showProductPicker.value = true
}

// 统一底部按钮风格（等高胶囊）
const btnPrimaryStyle = { height: '88rpx', borderRadius: '44rpx', fontSize: '30rpx', fontWeight: '600' }
const btnGhostStyle = { height: '88rpx', borderRadius: '44rpx', fontSize: '30rpx', background: '#F2F3F5', color: '#4E5969', border: 'none' }

const dictStore = useDictStore()

function preShipSpecText(row) {
  const unit = row.unitLabel || dictStore.getDictLabel('biz_product_unit', row.unit) || '件'
  const spec = row.specLabel || dictStore.getDictLabel('biz_product_spec', row.spec) || '件'
  const label = row.unitType === '1' ? unit : spec
  return row.packQty > 1 ? `${label} · 1${unit}=${row.packQty}${spec}` : label
}

// 单位类型切换：数量/单价自动换算，保持副单位总量不变（选项卡直接点选，重复点击不换算）
function setPreShipUnit(idx, unitType) {
  const row = preShipItems.value[idx]
  if (row.unitType === unitType) return
  row._manual = true
  const packQty = row.packQty || 1
  if (unitType === '2') {
    row.unitType = '2'
    row.quantity = row.qtySub
    row.salePrice = row.specPrice
  } else {
    row.unitType = '1'
    row.quantity = Math.round((row.qtySub / packQty) * 100) / 100
    row.salePrice = row.mainPrice
  }
}

async function loadPreShipItems() {
  const ids = selectedOrders.value.map(o => o.orderId)
  if (ids.length === 0) {
    preShipItems.value = []
    return
  }
  try {
    await Promise.all([dictStore.loadDict('biz_product_unit'), dictStore.loadDict('biz_product_spec')])
    const response = await orderItemsForPlan({ orderIds: ids.join(',') })
    const rows = response.data || []
    // 保留用户已调整的数量/勾选/单位状态，新增默认勾选（默认副单位，与数量口径一致）
    const old = new Map(preShipItems.value.map(r => [r.productId, r]))
    preShipItems.value = rows.map(r => {
      const prev = old.get(r.productId)
      const base = {
        ...r,
        packQty: r.packQty || 1,
        mainPrice: Number(r.mainPrice ?? r.salePrice ?? 0),
        specPrice: Number(r.specPrice ?? r.salePrice ?? 0),
        unitLabel: dictStore.getDictLabel('biz_product_unit', r.unit),
        specLabel: dictStore.getDictLabel('biz_product_spec', r.spec),
        unitType: '1',
        qtySub: Number(r.quantity) || 0, // 副单位总量（换算基准）
        quantity: +((Number(r.quantity) || 0) / (r.packQty || 1)).toFixed(2),
        salePrice: Number(r.mainPrice ?? r.salePrice ?? 0),
        _checked: true
      }
      if (prev) {
        base.unitType = prev.unitType
        base.salePrice = prev.salePrice
        base._checked = prev._checked
        base._manual = !!prev._manual
        // 数量默认随所选订单叠加刷新，仅手动调整过的行保留用户输入
        if (prev._manual) {
          base.qtySub = prev.qtySub
          base.quantity = prev.quantity
        }
      }
      return base
    })
  } catch (e) {
    console.error('加载预出货货品失败:', e)
    preShipItems.value = []
  }
}

function confirmOrderSelect() {
  showOrderPicker.value = false
  loadPreShipItems()
}

function adjustPreShipQty(idx, delta) {
  const row = preShipItems.value[idx]
  row._manual = true
  const next = (parseFloat(row.quantity) || 1) + delta
  row.quantity = Math.max(1, next)
  // 换算回副单位总量
  row.qtySub = row.unitType === '1' ? Math.round(row.quantity * (row.packQty || 1)) : Math.round(row.quantity)
}

async function loadOrdersForPlan() {
  if (!form.enterpriseId) {
    uni.showToast({ title: '请先选择企业', icon: 'none' })
    return
  }
  orderLoading.value = true
  try {
    const response = await listOrdersForPlan({ enterpriseId: form.enterpriseId, keyword: orderKeyword.value || undefined, pageNum: 1, pageSize: 100 })
    const data = response.data || response
    orderList.value = data.rows || []
  } catch (e) {
    console.error('加载可选订单失败:', e)
    orderList.value = []
  } finally {
    orderLoading.value = false
  }
}
const showEffectivePicker = ref(false)
const showExpiryPicker = ref(false)
const effectiveDatePickerModel = ref(Date.now())
const expiryDatePickerModel = ref(Date.now())

const enterpriseList = ref([])
const enterpriseKeyword = ref('')
const productOptions = ref([])
const searchProductKeyword = ref('')
const editingItemIndex = ref(-1)

let productSearchTimer = null
const giftAmountManuallyModified = ref(false)
const isAutoCalc = ref(false)
const planNameManuallyModified = ref(false)

const form = reactive({
  planId: undefined,
  planType: '',
  enterpriseId: undefined,
  enterpriseName: '',
  planName: '',
  commissionRate: '',
  planAmount: '',
  giftAmount: '',
  remainingAmount: 0,
  adjustReason: '',
  paidAmount: undefined,
  effectiveDate: '',
  expiryDate: '',
  remark: '',
  auditStatus: '',
  items: []
})

const itemForm = reactive({
  productId: undefined,
  productName: '',
  supplierId: undefined,
  supplierName: '',
  unitType: '1',
  packQty: 1,
  quantity: 1,
  spec: '',
  salePrice: 0,
  amount: 0,
  _mainPrice: null,
  unitLabel: '',
  specLabel: ''
})

const filteredEnterprises = computed(() => {
  if (!enterpriseKeyword.value) return enterpriseList.value
  const kw = enterpriseKeyword.value.toLowerCase()
  return enterpriseList.value.filter(e => (e.enterpriseName || '').toLowerCase().includes(kw))
})

const itemsTotalAmount = computed(() => {
  return (form.items || []).reduce((sum, item) => sum + (parseFloat(item.amount) || 0), 0)
})

// ============ 订单方案：回款比例（仅登记）+ 配货金额（默认=预出货明细金额合计，可手改） ============
const isOrderPlan = computed(() => mode.value === 'order' || form.planType === '2')
const orderGiftManuallyModified = ref(false)

// 预出货勾选明细金额合计（副单位口径：副单位数量 × 副单价）
const preShipCheckedTotal = computed(() => {
  return preShipItems.value
    .filter(r => r._checked)
    .reduce((sum, r) => sum + (Number(r.qtySub) || 0) * (Number(r.specPrice) || 0), 0)
})

// 货品实付合计（实付分摊单价×副单位数量）；驻店/服务卡实付=服务额度，不计货品让利
const goodsPaidTotal = computed(() => {
  return preShipItems.value
    .filter(r => r._checked && Number(r.qtySub) > 0)
    .reduce((sum, r) => {
      const unitPrice = Number(r.consumeUnitPrice) > 0 ? Number(r.consumeUnitPrice) : Number(r.specPrice || 0)
      return sum + Number(r.qtySub || 0) * unitPrice
    }, 0)
})

// 配货金额默认=订单实付合计（统一实付口径），手动调整后不再联动
watch(selectedOrdersPaidTotal, (val) => {
  if (mode.value !== 'order' || orderGiftManuallyModified.value) return
  form.giftAmount = String(Math.round(val * 100) / 100)
  form.remainingAmount = parseFloat(form.giftAmount) || 0
})

function onOrderGiftAmountChange() {
  orderGiftManuallyModified.value = true
  if (!form.planId) {
    form.remainingAmount = parseFloat(form.giftAmount) || 0
  }
}

// 订单实付总额（仅展示）：新增时=所选订单实付合计，编辑时=方案登记值
const orderPaidTotalDisplay = computed(() => {
  if (form.planId) {
    return parseFloat(form.paidAmount ?? form.planAmount) || 0
  }
  return selectedOrdersPaidTotal.value
})

function formatAmount(val) {
  const num = parseFloat(val)
  if (isNaN(num)) return '0.00'
  return num.toFixed(2)
}

function onGiftAmountChange() {
  if (isAutoCalc.value) return
  giftAmountManuallyModified.value = true
  if (!form.planId) {
    form.remainingAmount = parseFloat(form.giftAmount) || 0
  }
}

function calcGiftAmount() {
  if (giftAmountManuallyModified.value) return
  const planAmount = parseFloat(form.planAmount)
  const commissionRate = parseFloat(form.commissionRate)
  if (planAmount > 0 && commissionRate > 0) {
    isAutoCalc.value = true
    form.giftAmount = String(Math.round(planAmount * 100 / commissionRate * 100) / 100)
    form.remainingAmount = parseFloat(form.giftAmount) || 0
    nextTick(() => { isAutoCalc.value = false })
  }
}

function updatePlanName() {
  if (planNameManuallyModified.value) return
  const enterpriseName = form.enterpriseName || ''
  const rate = parseFloat(form.commissionRate)
  if (rate > 0) {
    form.planName = `${enterpriseName}-${rate}%`
  } else {
    form.planName = enterpriseName
  }
}

function onPlanNameChange() {
  planNameManuallyModified.value = true
}

watch(() => form.planAmount, () => calcGiftAmount())
watch(() => form.commissionRate, () => { calcGiftAmount(); updatePlanName() })

async function loadEnterprises() {
  try {
    const response = await listEnterprise({ pageNum: 1, pageSize: 100 })
    const data = response.data || response
    enterpriseList.value = data.rows || []
  } catch (e) { console.error('加载企业列表失败:', e) }
}

function selectEnterprise(item) {
  form.enterpriseId = item.enterpriseId
  form.enterpriseName = item.enterpriseName
  if (!planNameManuallyModified.value) {
    form.planName = mode.value === 'order' ? (item.enterpriseName + '订单方案') : item.enterpriseName
  }
  showEnterprisePicker.value = false
  if (mode.value === 'order') {
    orderKeyword.value = ''
    selectedOrders.value = []
    preShipItems.value = []
    orderGiftManuallyModified.value = false
    form.commissionRate = ''
    form.giftAmount = ''
    form.remainingAmount = 0
    loadOrdersForPlan()
  }
}

function onEnterpriseSearch() {}

async function loadProducts(keyword) {
  try {
    const response = await listProduct({ productName: keyword || '', status: '0', pageNum: 1, pageSize: 20 })
    const data = response.data || response
    productOptions.value = data.rows || []
  } catch (e) { console.error('加载货品列表失败:', e) }
}

function onProductSearch() {
  if (productSearchTimer) clearTimeout(productSearchTimer)
  productSearchTimer = setTimeout(() => loadProducts(searchProductKeyword.value), 400)
}

function selectProduct(p) {
  // 预出货货品添加模式：直接加入 preShipItems（默认主单位 1 件）
  if (preShipPickerMode.value) {
    preShipPickerMode.value = false
    showProductPicker.value = false
    const unitMap = { '1': '箱', '2': '件', '3': '套', '4': '罐', '5': '盒', '6': '袋', '7': '包' }
    const specMap = { '1': '支', '2': '瓶', '3': '件', '4': '套', '5': '片', '6': '个' }
    const packQty = Number(p.packQty) || 1
    const specPrice = Number(p.salePriceSpec) || 0
    preShipItems.value.push({
      productId: p.productId,
      productName: p.productName,
      packQty,
      unitLabel: unitMap[p.unit] || '', specLabel: specMap[p.spec] || '',
      unitType: '1',
      qtySub: packQty, quantity: 1,
      mainPrice: Number(p.salePrice) || 0,
      specPrice,
      salePrice: Number(p.salePrice) || 0,
      _checked: true
    })
    return
  }
  itemForm.productId = p.productId
  itemForm.productName = p.productName
  itemForm.supplierId = p.supplierId
  itemForm.supplierName = p.supplierName || ''
  itemForm.packQty = p.packQty || 1
  itemForm.unitType = '1'
  itemForm._mainPrice = p.salePrice || 0
  itemForm.salePrice = p.salePrice || 0
  const unitMap = { '1': '箱', '2': '件', '3': '套', '4': '罐', '5': '盒', '6': '袋', '7': '包' }
  const specMap = { '1': '支', '2': '瓶', '3': '件', '4': '套', '5': '片', '6': '个' }
  itemForm.unitLabel = unitMap[p.unit] || ''
  itemForm.specLabel = specMap[p.spec] || ''
  itemForm.spec = itemForm.unitLabel || ''
  calcItemAmount()
  showProductPicker.value = false
}

function onUnitTypeConfirm(e) {
  const item = e.value[0]
  const prevType = itemForm._prevUnitType || itemForm.unitType
  itemForm.unitType = item.value
  const packQty = Number(itemForm.packQty) > 0 ? Number(itemForm.packQty) : 1
  if (itemForm.unitType === '1') {
    itemForm.spec = itemForm.unitLabel || ''
  } else {
    itemForm.spec = itemForm.specLabel || ''
  }
  // 切换单位等值随动：整→拆 数量×packQty、单价÷packQty；拆→整 反之
  if (prevType !== itemForm.unitType) {
    const q = parseFloat(itemForm.quantity) || 0
    const p = parseFloat(itemForm.salePrice) || 0
    if (itemForm.unitType === '1') {
      itemForm.quantity = Math.round((q / packQty) * 100) / 100
      itemForm.salePrice = Math.round((p * packQty) * 100) / 100
    } else {
      itemForm.quantity = Math.round(q * packQty * 100) / 100
      itemForm.salePrice = Math.round((p / packQty) * 100) / 100
    }
  }
  // _mainPrice 始终表示主单位价（=拆价×packQty）
  itemForm._mainPrice = itemForm.unitType === '1'
    ? Math.round((parseFloat(itemForm.salePrice) || 0) * 100) / 100
    : Math.round((parseFloat(itemForm.salePrice) || 0) * packQty * 100) / 100
  itemForm._prevUnitType = itemForm.unitType
  calcItemAmount()
  showUnitTypePicker.value = false
}

function calcItemAmount() {
  itemForm.amount = (parseFloat(itemForm.salePrice) || 0) * (parseFloat(itemForm.quantity) || 0)
}

// 明细数量按行 unitType 的显示口径展示（'1' 主单位数量=存储拆值÷packQty，'2' 拆数量为原值），除不尽保留两位
function formatItemQty(item) {
  const n = Number(item.quantity) || 0
  return Math.round(n * 100) / 100
}

// 单位文本：行上 unitLabel/specLabel 优先（行上已有则用行上），否则用字典翻译 product.unit/product.spec
function itemUnitText(item) {
  const isMain = String(item.unitType) === '1'
  const onRow = isMain ? item.unitLabel : item.specLabel
  if (onRow) return onRow
  const product = item.product || {}
  const dictType = isMain ? 'biz_product_unit' : 'biz_product_spec'
  const dictValue = isMain ? product.unit : product.spec
  return (dictValue ? dictStore.getDictLabel(dictType, dictValue) : '') || item.spec || ''
}

function addItem() {
  editingItemIndex.value = -1
  Object.assign(itemForm, {
    productId: undefined, productName: '', supplierId: undefined, supplierName: '',
    unitType: '1', packQty: 1, quantity: 1, spec: '', salePrice: 0, amount: 0,
    _mainPrice: null, unitLabel: '', specLabel: '', _prevUnitType: '1'
  })
  showItemForm.value = true
  loadProducts('')
}

function editItem(index) {
  editingItemIndex.value = index
  const item = form.items[index]
  Object.assign(itemForm, { ...item })
  itemForm._prevUnitType = item.unitType
  showItemForm.value = true
  loadProducts('')
}

function removeItem(index) {
  uni.showModal({
    title: '提示',
    content: '确认删除该明细?',
    success: (res) => { if (res.confirm) form.items.splice(index, 1) }
  })
}

function confirmItem() {
  if (!itemForm.productId) { uni.showToast({ title: '请选择货品', icon: 'none' }); return }
  if (!itemForm.quantity || itemForm.quantity < 1) { uni.showToast({ title: '请输入数量', icon: 'none' }); return }
  const itemData = { ...itemForm }
  delete itemData._mainPrice
  delete itemData._prevUnitType
  if (editingItemIndex.value >= 0) {
    form.items[editingItemIndex.value] = itemData
  } else {
    form.items.push(itemData)
  }
  showItemForm.value = false
}

function onEffectiveDateConfirm(e) {
  const date = new Date(Number(e.value))
  form.effectiveDate = date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0')
  showEffectivePicker.value = false
}

function onExpiryDateConfirm(e) {
  const date = new Date(Number(e.value))
  form.expiryDate = date.getFullYear() + '-' + String(date.getMonth() + 1).padStart(2, '0') + '-' + String(date.getDate()).padStart(2, '0')
  showExpiryPicker.value = false
}

async function loadDetail() {
  if (!planId.value) return
  giftAmountManuallyModified.value = false
  planNameManuallyModified.value = true
  remainingManuallyModified.value = false
  try {
    uni.showLoading({ title: '加载中...' })
    const response = await getPlan(planId.value)
    const data = response.data || response
    Object.assign(form, {
      planId: data.planId,
      planType: data.planType || '',
      enterpriseId: data.enterpriseId,
      enterpriseName: data.enterpriseName || (data.enterprise && data.enterprise.enterpriseName) || '',
      planName: data.planName || '',
      commissionRate: data.commissionRate != null ? String(data.commissionRate) : '',
      planAmount: data.planAmount != null ? String(data.planAmount) : '',
      giftAmount: data.giftAmount != null ? String(data.giftAmount) : '',
      remainingAmount: data.remainingAmount || 0,
      paidAmount: data.paidAmount,
      effectiveDate: data.effectiveDate || '',
      expiryDate: data.expiryDate || '',
      remark: data.remark || '',
      auditStatus: data.auditStatus || '',
      items: (data.items || []).map(item => {
        // 编辑回载反换算：存储拆值/拆价 → 显示口径（'1'：数量÷packQty、单价×packQty；'2'：原值），再次保存时原有换算恰好还原
        const pk = Number(item.packQty) > 0 ? Number(item.packQty) : 1
        if (String(item.unitType) !== '1') return { ...item }
        return {
          ...item,
          quantity: Math.round((Number(item.quantity) || 0) / pk * 100) / 100,
          salePrice: Math.round((Number(item.salePrice) || 0) * pk * 100) / 100
        }
      })
    })
    // 订单方案编辑：保留回填的配货金额，不再联动预出货明细；回填明细与关联订单供调整（支持增删改关联订单）
    if (data.planType === '2') {
      orderGiftManuallyModified.value = true
      // 已退款订单锁定为已选（_locked）：平账基准必须保留关联，展示"退单"tag 不可取消
      selectedOrders.value = (data.orders || []).map(o => ({
        ...o,
        dealAmount: o.dealAmount ?? o.orderAmount ?? 0,
        _locked: String(o.refundFlag ?? o.refund_flag ?? '0') === '1'
      }))
      preShipItems.value = (data.items || []).map(it => ({
        itemId: it.itemId,
        productId: it.productId,
        productName: it.productName,
        packQty: it.packQty || 1,
        unitLabel: it.spec || '', specLabel: it.spec || '',
        unitType: '1',
        qtySub: Number(it.quantity) || 0,
        quantity: +((Number(it.quantity) || 0) / (it.packQty || 1)).toFixed(2),
        mainPrice: (Number(it.salePrice) || 0) * (it.packQty || 1),
        specPrice: Number(it.salePrice) || 0,
        salePrice: (Number(it.salePrice) || 0) * (it.packQty || 1),
        _checked: true, _saved: true
      }))
    }
  } catch (e) {
    console.error('加载详情失败:', e)
    uni.showToast({ title: '加载失败', icon: 'none' })
  } finally { uni.hideLoading() }
}

async function submitForm() {
  if (!form.enterpriseId) { uni.showToast({ title: '请选择企业', icon: 'none' }); return }
  if (!form.planName) { uni.showToast({ title: '请输入方案名称', icon: 'none' }); return }

  // 订单方案：配货金额自由填写（默认=预出货明细金额合计），回款比例仅登记
  if (isOrderPlan.value) {
    if (!form.giftAmount || parseFloat(form.giftAmount) <= 0) { uni.showToast({ title: '请填写配货金额', icon: 'none' }); return }
    if (!form.planId && selectedOrders.value.length === 0) { uni.showToast({ title: '请选择至少一个销售订单', icon: 'none' }); return }
    submitting.value = true
    try {
      const payload = {
        planType: '2',
        enterpriseId: form.enterpriseId,
        planName: form.planName,
        commissionRate: form.commissionRate ? parseFloat(form.commissionRate) : 0,
        giftAmount: parseFloat(form.giftAmount) || 0,
        effectiveDate: form.effectiveDate || null,
        expiryDate: form.expiryDate || null,
        remark: form.remark || null
      }
      const itemsPayload = preShipItems.value.filter(r => r._checked && Number(r.qtySub) > 0).map(r => ({
        itemId: r.itemId || undefined,
        productId: r.productId,
        productName: r.productName,
        spec: r.unitType === '1' ? (r.unitLabel || '') : (r.specLabel || ''),
        quantity: Number(r.qtySub) || 0,
        salePrice: r.specPrice,
        consumeUnitPrice: r.consumeUnitPrice, // 实付分摊单价（发货消耗扣减用），无此值按货值扣
        unitType: '2',
        packQty: r.packQty || 1
      }))
      if (form.planId) {
        // 编辑：带关联订单与明细（可调整数量/品类），增量同步到方案明细
        await updatePlan({ planId: form.planId, ...payload, orderIds: selectedOrders.value.map(o => o.orderId), items: itemsPayload })
        uni.showToast({ title: '保存成功', icon: 'success' })
        setTimeout(() => goBack(), 1500)
        return
      }
      await addPlan({
        ...payload,
        orderIds: selectedOrders.value.map(o => o.orderId),
        items: itemsPayload
      })
      uni.showToast({ title: '订单方案创建成功，已保存为草稿，请提交审核', icon: 'none', duration: 2500 })
      setTimeout(() => goBack(), 1500)
    } catch (e) {
      uni.showToast({ title: e?.message || '保存失败', icon: 'none' })
    } finally { submitting.value = false }
    return
  }

  if (!form.planAmount || parseFloat(form.planAmount) <= 0) { uni.showToast({ title: '请输入方案金额', icon: 'none' }); return }
  if (!form.giftAmount || parseFloat(form.giftAmount) <= 0) { uni.showToast({ title: '请输入配赠金额', icon: 'none' }); return }
  if (form.items.some(item => !(parseFloat(item.quantity) > 0))) { uni.showToast({ title: '明细数量必须大于0', icon: 'none' }); return }

  submitting.value = true
  try {
    const formData = {
      planId: form.planId || undefined,
      enterpriseId: form.enterpriseId,
      planName: form.planName,
      commissionRate: form.commissionRate ? parseFloat(form.commissionRate) : 0,
      planAmount: parseFloat(form.planAmount) || 0,
      giftAmount: parseFloat(form.giftAmount) || 0,
      effectiveDate: form.effectiveDate || null,
      expiryDate: form.expiryDate || null,
      remark: form.remark || null,
      items: form.items.map(item => ({
        itemId: item.itemId || undefined,
        productId: item.productId,
        productName: item.productName,
        supplierId: item.supplierId,
        unitType: item.unitType,
        packQty: item.packQty || 1,
        quantity: parseFloat(item.quantity) || 0,
        spec: item.spec || '',
        salePrice: parseFloat(item.salePrice) || 0,
        amount: parseFloat(item.amount) || 0
      }))
    }

    if (remainingManuallyModified.value) {
      if (!String(form.adjustReason || '').trim()) { uni.showToast({ title: '手工调整剩余金额必须填写调整原因', icon: 'none' }); return }
      formData.remainingAmount = parseFloat(form.remainingAmount) || 0
      formData.adjustReason = form.adjustReason
    }

    let res
    if (formData.planId) {
      res = await updatePlan(formData)
    } else {
      delete formData.planId
      res = await addPlan(formData)
    }

    const savedPlanId = formData.planId || (res.data?.planId || res.data)
    const isEdit = !!formData.planId
    const canSubmit = !isEdit || form.auditStatus === '0' || form.auditStatus === '4'

    if (canSubmit) {
      uni.showModal({
        title: '提示',
        content: '保存成功，是否提交审核？',
        success: async (modalRes) => {
          if (modalRes.confirm) {
            try {
              await submitAuditPlan(savedPlanId || form.planId)
              uni.showToast({ title: '提交审核成功', icon: 'success' })
              setTimeout(() => goBack(), 1500)
            } catch (e) {
              uni.showToast({ title: '提交审核失败', icon: 'none' })
              setTimeout(() => goBack(), 1500)
            }
          } else {
            setTimeout(() => goBack(), 500)
          }
        }
      })
    } else {
      uni.showToast({ title: '保存成功', icon: 'success' })
      setTimeout(() => goBack(), 1500)
    }
  } catch (e) {
    console.error('提交失败:', e)
    const msg = e?.msg || e?.message || '操作失败，请重试'
    uni.showToast({ title: msg, icon: 'none', duration: 2000 })
  } finally { submitting.value = false }
}

function goEdit() { mode.value = 'edit'; uni.setNavigationBarTitle({ title: '编辑方案' }) }

function goBack() {
  const pages = getCurrentPages()
  if (pages.length > 1) uni.navigateBack()
  else uni.redirectTo({ url: '/pages/business/plan/index' })
}

onMounted(() => {
  const pages = getCurrentPages()
  const currentPage = pages[pages.length - 1]
  const options = currentPage.options || {}
  mode.value = options.mode || 'add'
  planId.value = options.id ? parseInt(options.id) : null

  if (mode.value === 'add') {
    giftAmountManuallyModified.value = false
    uni.setNavigationBarTitle({ title: '新增预付方案' })
    loadEnterprises()
  } else if (mode.value === 'order') {
    giftAmountManuallyModified.value = false
    uni.setNavigationBarTitle({ title: '新增订单方案' })
    loadEnterprises()
  } else if (mode.value === 'edit') {
    uni.setNavigationBarTitle({ title: '编辑方案' })
    loadDetail()
  } else {
    uni.setNavigationBarTitle({ title: '方案详情' })
    loadDetail()
  }
})
</script>

<style lang="scss" scoped>
page { background-color: #F5F7FA; }
.form-container { min-height: 100vh; padding-bottom: 140rpx; }

.form-section { margin: 24rpx; background: #fff; border-radius: 20rpx; padding: 32rpx; box-shadow: 0 4rpx 20rpx rgba(0, 0, 0, 0.05); }
.section-title { font-size: 30rpx; font-weight: 600; color: #1D2129; margin-bottom: 24rpx; }
.form-tabs { display: flex; background: #F2F3F5; border-radius: 12rpx; padding: 4rpx; margin-bottom: 24rpx;
  .form-tab { flex: 1; height: 64rpx; line-height: 64rpx; text-align: center; font-size: 26rpx; color: #4E5969; border-radius: 8rpx; white-space: nowrap;
    &.active { background: #fff; color: #3D6DF7; font-weight: 600; box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.06); }
  }
}
.section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24rpx; }
.section-tip { font-size: 22rpx; color: #86909C; line-height: 1.5; margin: -8rpx 0 20rpx; }

.add-item-btn { display: flex; align-items: center; gap: 6rpx; padding: 8rpx 20rpx; background: #E8F0FE; border-radius: 24rpx;
  text { font-size: 24rpx; color: #3D6DF7; font-weight: 500; }
}

.form-field { margin-bottom: 20rpx; }
.field-input-box { display: flex; align-items: center; background: #F7F8FA; border-radius: 12rpx; padding: 0 20rpx; height: 88rpx; gap: 16rpx; border: 2rpx solid transparent; transition: all 0.2s;
  &:active { background: #EFF0F1; }
  &.field-readonly { opacity: 0.8; }
}
.field-input { flex: 1; font-size: 30rpx; color: #1D2129; height: 88rpx; line-height: 88rpx; }
.field-placeholder { color: #C9CDD4; font-size: 30rpx; }
.field-textarea-box { display: flex; flex-direction: column; background: #F7F8FA; border-radius: 12rpx; padding: 16rpx 20rpx; gap: 8rpx; border: 2rpx solid transparent; }
.textarea-prefix { display: flex; align-items: center; gap: 10rpx; }
.prefix-text { font-size: 26rpx; color: #86909C; font-weight: 500; }
.field-textarea { width: 100%; min-height: 120rpx; font-size: 28rpx; color: #1D2129; line-height: 1.6; }
.form-row { display: flex; gap: 20rpx; }
.half-width { flex: 1; min-width: 0;
  .field-input-box { height: 80rpx; }
  .field-input { height: 80rpx; line-height: 80rpx; font-size: 28rpx; }
}

.items-list { display: flex; flex-direction: column; gap: 16rpx; }
.item-card { background: #F7F8FA; border-radius: 12rpx; padding: 20rpx; }
.item-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12rpx; }
.item-name { font-size: 28rpx; font-weight: 500; color: #1D2129; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.item-actions { display: flex; gap: 16rpx; }
.action-btn { padding: 8rpx; }
.item-body { display: flex; flex-direction: column; gap: 8rpx; }
.item-info-row { display: flex; align-items: center; gap: 8rpx; }
.item-label { font-size: 24rpx; color: #86909C; }
.item-value { font-size: 24rpx; color: #4E5969;
  &.price { color: #FF6B35; font-weight: 500; }
}
.empty-items { padding: 40rpx 0; text-align: center; }
.empty-text { font-size: 26rpx; color: #C9CDD4; }

.items-summary {
  margin-top: 16rpx;
  padding: 16rpx 20rpx;
  background: #F7F8FA;
  border-radius: 12rpx;
}
.summary-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8rpx 0;
}
.summary-label {
  font-size: 26rpx;
  color: #86909C;
}
.summary-value {
  font-size: 28rpx;
  color: #1D2129;
  font-weight: 500;
  &.amount-warning {
    color: #F53F3F;
  }
}
.summary-warning {
  font-size: 24rpx;
  color: #F53F3F;
}

.picker-content { padding: 30rpx; background: #fff; }
.picker-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20rpx; }
.picker-title { font-size: 32rpx; font-weight: 600; color: #1D2129; }
.picker-close { padding: 8rpx; }
.picker-search-row { display: flex; align-items: center; gap: 16rpx; margin-bottom: 20rpx; }
.picker-search { flex: 1; display: flex; align-items: center; background: #F7F8FA; border-radius: 36rpx; padding: 0 24rpx; height: 72rpx; gap: 12rpx; }
.picker-select-all { flex-shrink: 0; height: 60rpx; line-height: 60rpx; padding: 0 28rpx; border-radius: 30rpx; background: #EEF3FF; font-size: 26rpx; color: #3D6DF7; white-space: nowrap;
  &.checked { background: #3D6DF7; color: #fff; }
}
.picker-search-input { flex: 1; font-size: 28rpx; color: #1D2129; height: 72rpx; }
.picker-list { }
.picker-item { display: flex; justify-content: space-between; align-items: center; padding: 24rpx 16rpx; border-bottom: 1rpx solid #F2F3F5;
  &.active { background: #E8F0FE; }
  &:active { background: #F5F7FA; }
}
.picker-item-text { font-size: 28rpx; color: #1D2129; flex: 1; }
.picker-item-status { font-size: 22rpx; padding: 4rpx 12rpx; border-radius: 4rpx; background: #F2F3F5; color: #86909C;
  &.active { background: #E8FFEA; color: #00B42A; }
}
.picker-item-price { font-size: 26rpx; color: #FF6B35; font-weight: 500; }

.item-form-content { padding: 0 0 20rpx; }
.item-amount-row { display: flex; justify-content: space-between; align-items: center; padding: 20rpx 0; border-top: 1rpx solid #F2F3F5; margin-top: 8rpx; }
.item-amount-label { font-size: 28rpx; color: #86909C; }
.item-amount-value { font-size: 32rpx; color: #FF6B35; font-weight: 600; }

.picker-actions { display: flex; gap: 20rpx; padding-top: 20rpx; border-top: 1rpx solid #E5E6EB; .u-button { flex: 1; } }

/* 订单方案：选单相关 */
.order-select-box { .order-select-text { flex: 1; font-size: 28rpx; color: #1D2129; &.placeholder { color: #C9CDD4; } } }
.selected-orders { margin: 16rpx 0 20rpx; display: flex; flex-direction: column; gap: 12rpx; }

/* 预出货货品 */
.pre-ship-section { margin: 0 0 20rpx; }
.pre-ship-header { display: flex; flex-direction: column; gap: 8rpx; margin-bottom: 16rpx;
  .pre-ship-header-main { display: flex; justify-content: space-between; align-items: center; gap: 16rpx; }
  .pre-ship-actions { display: flex; align-items: center; gap: 16rpx; flex-shrink: 0; }
  .pre-ship-count { font-size: 30rpx; font-weight: 600; color: #1D2129; white-space: nowrap; }
  .pre-ship-sub { font-size: 24rpx; color: #86909C; }
  .psi-add { display: flex; align-items: center; gap: 6rpx; height: 52rpx; padding: 0 20rpx; border-radius: 26rpx; background: #EEF3FF; white-space: nowrap;
    text { font-size: 22rpx; color: #3D6DF7; font-weight: 500; }
  }
}
.pre-ship-item { display: flex; align-items: flex-start; gap: 12rpx; padding: 16rpx; margin-bottom: 12rpx; background: #FAFBFC; border: 1rpx solid #F2F3F5; border-radius: 16rpx;
  &.unchecked { opacity: 0.55; }
  &:last-child { margin-bottom: 0; }
}
.psi-check { width: 44rpx; height: 44rpx; flex-shrink: 0; display: flex; justify-content: center; align-items: center; }
.psi-body { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 8rpx; }
.psi-head { display: flex; align-items: center; gap: 12rpx;
  .psi-name { flex: 1; min-width: 0; font-size: 30rpx; font-weight: 600; color: #1D2129; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .psi-del { width: 48rpx; height: 48rpx; flex-shrink: 0; display: flex; justify-content: center; align-items: center; background: #F2F3F5; border-radius: 50%; }
}
.psi-spec { font-size: 24rpx; color: #86909C; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.psi-panel { margin-top: 16rpx; display: flex; flex-direction: column; gap: 14rpx; }
.psi-unit-tabs { display: flex; background: #F2F3F5; border-radius: 12rpx; padding: 4rpx;
  .unit-tab { flex: 1; height: 60rpx; line-height: 60rpx; text-align: center; font-size: 24rpx; color: #4E5969; border-radius: 8rpx; white-space: nowrap;
    &.active { background: #fff; color: #3D6DF7; font-weight: 600; box-shadow: 0 2rpx 8rpx rgba(0, 0, 0, 0.06); }
  }
}
.psi-line { display: flex; align-items: center; justify-content: space-between; gap: 16rpx;
  .psi-line-label { flex-shrink: 0; font-size: 24rpx; color: #86909C; }
  .psi-qty { display: flex; align-items: center; gap: 16rpx;
    .qty-btn { flex-shrink: 0; width: 52rpx; height: 52rpx; line-height: 52rpx; text-align: center; background: #F2F3F5; border-radius: 50%; color: #1D2129; font-size: 30rpx; }
    .qty-value { min-width: 88rpx; text-align: center; font-size: 30rpx; font-weight: 600; color: #1D2129; }
  }
  .psi-amount { min-width: 224rpx; text-align: center; font-size: 30rpx; font-weight: 600; color: #1D2129; white-space: nowrap; }
}
.selected-order-item { background: #F7F8FA; border-radius: 12rpx; overflow: hidden;
  .so-row { display: flex; align-items: center; gap: 12rpx; padding: 16rpx 20rpx; }
  .so-no { font-size: 24rpx; color: #1D2129; flex: 1.4; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .so-refund-tag { font-size: 20rpx; color: #CB2634; background: #FFECE8; padding: 2rpx 12rpx; border-radius: 6rpx; flex-shrink: 0; }
  .so-name { font-size: 24rpx; color: #86909C; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .so-amount { font-size: 24rpx; color: #FF6B35; font-weight: 500; white-space: nowrap; }
  .so-detail { background: #fff; border-top: 1rpx solid #F2F3F5; padding: 12rpx 20rpx; display: flex; flex-direction: column; gap: 10rpx; }
  .so-detail-row { display: flex; align-items: center; gap: 12rpx;
    .sdr-name { flex: 1; min-width: 0; font-size: 24rpx; color: #1D2129; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .sdr-qty { width: 90rpx; text-align: right; font-size: 24rpx; color: #86909C; white-space: nowrap; }
    .sdr-amount { width: 150rpx; text-align: right; font-size: 24rpx; color: #FF6B35; white-space: nowrap; }
  }
}
.order-picker-wrap { border-bottom: 1rpx solid #F2F3F5;
  .order-picker-item.refunded { opacity: .55; }
  .picker-item { border-bottom: none; }
}
.order-item-arrow { flex-shrink: 0; padding: 8rpx; }
.od-detail { background: #F7F8FA; padding: 12rpx 20rpx; display: flex; flex-direction: column; gap: 10rpx; }
.od-row { display: flex; align-items: center; gap: 12rpx;
  .od-name { flex: 1; min-width: 0; font-size: 24rpx; color: #1D2129; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .od-price { width: 130rpx; text-align: right; font-size: 24rpx; color: #4E5969; white-space: nowrap; }
  .od-qty { width: 80rpx; text-align: right; font-size: 24rpx; color: #86909C; white-space: nowrap; }
  .od-paid { width: 130rpx; text-align: right; font-size: 24rpx; color: #FF6B35; white-space: nowrap; }
}
.od-head .od-name, .od-head .od-price, .od-head .od-qty, .od-head .od-paid { font-size: 22rpx; color: #86909C; }
.order-picker-item { gap: 16rpx;
  .order-item-main { flex: 1; display: flex; flex-direction: column; gap: 6rpx; overflow: hidden;
    .order-item-no-row { display: flex; align-items: center; gap: 12rpx; }
    .order-item-no { font-size: 26rpx; color: #1D2129; }
    .order-item-refund-tag { font-size: 20rpx; color: #CB2634; background: #FFECE8; padding: 2rpx 12rpx; border-radius: 6rpx; flex-shrink: 0; }
    .order-item-customer { font-size: 22rpx; color: #86909C; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  }
  .order-item-amount { font-size: 26rpx; color: #FF6B35; font-weight: 500; }
}
.popup-actions { display: flex; gap: 20rpx; padding-top: 20rpx; border-top: 1rpx solid #E5E6EB; .u-button { flex: 1; } }

.form-actions { position: fixed; left: 24rpx; right: 24rpx; bottom: 40rpx; display: flex; gap: 20rpx; z-index: 100;
  .u-button { flex: 1; height: 88rpx; border-radius: 44rpx; font-size: 30rpx; font-weight: 600; }
}
</style>
