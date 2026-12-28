<template>
  <view class="order-container">
    <view class="customer-info" v-if="customerInfo">
      <view class="info-row">
        <u-icon name="account-fill" size="18" color="#3D6DF7"></u-icon>
        <text class="customer-name">{{ customerInfo.customerName }}</text>
        <text class="customer-phone" @click="callPhone(customerInfo.phone)">{{ customerInfo.phone }}</text>
      </view>
      <view class="info-row">
        <u-icon name="map" size="14" color="#86909C"></u-icon>
        <text class="store-name">{{ enterpriseName }} · {{ storeName }}</text>
      </view>
    </view>

    <u-tabs :list="tabList" :current="currentTab" @click="onTabChange" :activeStyle="{ color: '#3D6DF7', fontWeight: 'bold' }" :lineColor="'#3D6DF7'" :scrollable="false"></u-tabs>

    <view class="tab-content">
      <view v-if="currentTab === 0" class="tab-panel panel-order">
        <view class="package-name-section base-info-row">
          <view class="base-info-col">
            <view class="section-title-row">
              <u-icon name="gift-fill" size="16" color="#3D6DF7"></u-icon>
              <text class="section-label">套餐名称</text>
            </view>
            <input class="package-name-input" type="text" v-model="orderPackageName" placeholder="请输入（选填）" />
          </view>
          <view class="base-info-col">
            <view class="section-title-row">
              <u-icon name="clock" size="16" color="#3D6DF7"></u-icon>
              <text class="section-label">开单时间</text>
            </view>
            <view class="time-picker-row" :class="{ 'time-disabled': !allowTimeModify }" @click="allowTimeModify && (showTimePicker = true)">
              <text class="time-display">{{ orderTime ? orderTime.substring(0, 16) : '点击选择时间' }}</text>
              <u-icon name="lock" size="14" color="#86909C" v-if="!allowTimeModify"></u-icon>
              <u-icon name="arrow-right" size="14" color="#86909C" v-else></u-icon>
            </view>
          </view>
        </view>
        <u-datetime-picker v-model="orderTimeValue" :show="showTimePicker" mode="datetime" @confirm="onTimeConfirm" @cancel="showTimePicker = false" />

        <view class="items-section">
          <view class="section-header">
            <view class="section-title-row">
              <u-icon name="list" size="16" color="#3D6DF7"></u-icon>
              <text class="section-label">品项列表</text>
            </view>
            <view class="add-item-btn" @click="addOrderItemRow">
              <u-icon name="plus-circle-fill" size="15" color="#3D6DF7"></u-icon>
              <text class="add-item-text">添加品项</text>
            </view>
          </view>

          <view v-for="(item, index) in orderItems" :key="index" class="item-card">
            <view class="item-card-header">
              <view class="item-index-wrap">
                <u-icon name="edit-pen" size="13" color="#3D6DF7"></u-icon>
                <text class="item-index">品项 {{ index + 1 }}</text>
              </view>
              <view class="item-delete" @click="removeOrderItem(index)" v-if="orderItems.length > 1">
                <u-icon name="trash" size="14" color="#F56C6C"></u-icon>
                <text class="delete-text">删除</text>
              </view>
            </view>
            <view class="item-form">
              <view class="form-row">
                <text class="form-label">名称</text>
                <input class="form-input" type="text" v-model="item.productName" placeholder="搜索卡项" @focus="openCardItemSearch(index)" readonly />
                <u-icon name="search" size="16" color="#86909C" @click="openCardItemSearch(index)"></u-icon>
              </view>
              <view class="form-row payment-details-section">
                <view class="payment-details-header">
                  <text class="form-label">付款方式</text>
                  <view class="add-detail-row" v-if="getAvailableMethods(item).length > 0">
                    <view class="add-detail-btn" v-for="m in getAvailableMethods(item)" :key="m.value" @click="addPaymentMethod(index, m.value)">
                      <u-icon name="plus-circle" size="11" color="#3D6DF7"></u-icon>
                      <text class="add-detail-text">{{ m.label }}</text>
                    </view>
                  </view>
                </view>
                <view class="payment-details-list">
                  <view v-for="(detail, dIdx) in item.paymentDetails" :key="dIdx" class="payment-detail-item">
                    <view class="detail-method-tag" :class="'tag-' + detail.method">
                      <text>{{ getPaymentDetailLabel(detail) }}</text>
                    </view>
                    <input class="detail-amount-input" type="digit" v-model="detail.amount" placeholder="0.00" @focus="onAmountFocus" @input="calcItemAuto(index)" />
                    <view class="detail-delete" @click="item.paymentDetails.splice(dIdx, 1); calcItemAuto(index)" v-if="item.paymentDetails.length > 1">
                      <u-icon name="close" size="12" color="#F56C6C"></u-icon>
                    </view>
                  </view>
                </view>
              </view>
              <view class="form-row">
                <text class="form-label">次数</text>
                <input class="form-input" type="number" v-model="item.quantity" placeholder="1" @input="calcItemAuto(index)" :disabled="!packageQuantityEditable" />
              </view>
              <view class="form-row">
                <text class="form-label">成交金额</text>
                <input class="form-input" type="digit" v-model="item.dealAmount" placeholder="0.00" @input="onDealAmountInput(index)" :disabled="!packageDealAmountEditable" />
              </view>
              <view class="form-row readonly">
                <text class="form-label">单次价</text>
                <text class="form-value auto-hint">¥{{ calcUnitPrice(item) }}</text>
              </view>
              <view class="form-row readonly amount-summary-row">
                <text class="form-label">实付/欠款</text>
                <view class="amount-summary-values">
                  <text class="amount-paid">¥{{ getDetailPaidAmount(item).toFixed(2) }}</text>
                  <text class="amount-divider" v-if="allowOwed">/</text>
                  <text class="amount-owed" v-if="allowOwed" :class="{ 'has-owed': getDetailOwedAmount(item) > 0 }">¥{{ getDetailOwedAmount(item).toFixed(2) }}</text>
                </view>
              </view>
            </view>
          </view>
        </view>

        <view class="more-section">
          <view class="more-header" @click="showMoreFields = !showMoreFields">
            <view class="more-title-wrap">
              <u-icon name="home" size="16" color="#3D6DF7"></u-icon>
              <text class="section-label">归属与备注</text>
            </view>
            <text class="more-summary" v-if="!showMoreFields">{{ moreSummaryText }}</text>
            <u-icon :name="showMoreFields ? 'arrow-up' : 'arrow-down'" size="14" color="#86909C"></u-icon>
          </view>
          <view v-if="showMoreFields" class="more-body">
            <view class="more-row" @click="openDeptSelect('order')">
              <text class="more-label">所属部门</text>
              <text class="more-value" :style="orderDeptId ? '' : 'color: #86909C'">{{ getDeptNameById(orderDeptId) || '搜索选择部门' }}</text>
              <u-icon name="arrow-right" size="14" color="#86909C"></u-icon>
            </view>
            <view class="more-row" @click="openEmployeeSelect('salesperson')">
              <text class="more-label">销售人</text>
              <text class="more-value" :style="orderSalespersonIds.length ? '' : 'color: #86909C'">{{ getSelectedEmployeeNames('salesperson') || '搜索选择销售人' }}</text>
              <u-icon name="arrow-right" size="14" color="#86909C"></u-icon>
            </view>
            <view class="more-row" @click="openEmployeeSelect('manager')">
              <text class="more-label">管理人</text>
              <text class="more-value" :style="orderManagerIds.length ? '' : 'color: #86909C'">{{ getSelectedEmployeeNames('manager') || '搜索选择管理人（选填）' }}</text>
              <u-icon name="arrow-right" size="14" color="#86909C"></u-icon>
            </view>
            <view class="more-row">
              <text class="more-label">门店成交人</text>
              <input class="more-input" type="text" v-model="orderStoreDealer" placeholder="请输入（选填）" />
            </view>
            <view class="more-block">
              <text class="more-label">顾客反馈</text>
              <u-textarea v-model="orderCustomerFeedback" placeholder="请输入顾客反馈（选填）" count :maxlength="500" height="70" :customStyle="{ background: '#F7F8FA', borderRadius: '8rpx', fontSize: '26rpx' }"></u-textarea>
            </view>
            <view class="more-block">
              <text class="more-label">备注</text>
              <u-textarea v-model="orderRemark" placeholder="请输入备注（选填）" count :maxlength="500" height="70" :customStyle="{ background: '#F7F8FA', borderRadius: '8rpx', fontSize: '26rpx' }"></u-textarea>
            </view>
          </view>
        </view>

        <!-- 开单底部固定操作条：费用合计 + 提交订单 -->
        <view class="submit-bar">
          <view class="submit-summary">
            <view class="ss-item">
              <text class="ss-label">成交</text>
              <text class="ss-value">¥{{ totalDealAmount.toFixed(2) }}</text>
            </view>
            <view class="ss-item">
              <text class="ss-label">实付</text>
              <text class="ss-value paid">¥{{ totalPaidAmount.toFixed(2) }}</text>
            </view>
            <view class="ss-item" v-if="totalOwedAmount > 0">
              <text class="ss-label">欠款</text>
              <text class="ss-value owed">¥{{ totalOwedAmount.toFixed(2) }}</text>
            </view>
          </view>
          <view class="submit-btn-wrap">
            <u-button v-if="checkPermi('business:sales:add')" type="primary" text="提交订单" :loading="submitting" @click="submitOrder" :customStyle="{ borderRadius: '12rpx', height: '76rpx', padding: '0 24rpx' }"></u-button>
          </view>
        </view>
      </view>

      <view v-if="currentTab === 1" class="tab-panel">
        <view v-if="orderList.length > 0" class="record-list">
          <view v-for="item in orderList" :key="item.orderId" class="record-card">
            <view class="rc-header">
              <view class="rc-header-left">
                <u-icon name="file-text" size="28" color="#3D6DF7"></u-icon>
                <text class="rc-no">{{ item.orderNo || ('ORD' + item.orderId) }}</text>
              </view>
              <text class="rc-status" :class="'st-' + item.orderStatus">{{ getOrderStatusName(item.orderStatus) }}</text>
            </view>

            <view class="rc-items" v-if="item.items && item.items.length">
              <view v-for="(it, idx) in item.items" :key="idx" class="rc-item-row">
                <u-icon name="checkbox-mark" size="24" color="#3D6DF7"></u-icon>
                <text class="rc-item-name">{{ it.productName || '未命名品项' }}</text>
                <text class="rc-item-qty">×{{ it.quantity || 1 }}</text>
                <text class="rc-item-price">¥{{ Number(it.dealAmount || 0).toFixed(2) }}</text>
              </view>
            </view>

            <view class="rc-divider" v-if="item.items && item.items.length"></view>

            <view class="rc-amounts">
              <view class="rc-amount-group">
                <text class="rc-amt-label">成交</text>
                <text class="rc-amt-deal">¥{{ Number(item.dealAmount || 0).toFixed(2) }}</text>
              </view>
              <view class="rc-amount-group">
                <text class="rc-amt-label">实付</text>
                <text class="rc-amt-paid">¥{{ Number(item.paidAmount || 0).toFixed(2) }}</text>
              </view>
              <view class="rc-amount-group" v-if="Number(item.owedAmount || 0) > 0">
                <text class="rc-amt-label">欠款</text>
                <text class="rc-amt-owed">¥{{ Number(item.owedAmount || 0).toFixed(2) }}</text>
              </view>
              <view class="rc-amount-group" v-if="item.paymentMethod">
                <text class="rc-amt-label">付款</text>
                <text class="rc-amt-method">{{ getPaymentMethodName(item.paymentMethod) }}</text>
              </view>
            </view>

            <view class="rc-footer">
              <view class="rc-meta-row" v-if="item.storeDealer || item.creatorUserName">
                <view class="rc-meta-item">
                  <u-icon name="account" size="18" color="#86909C"></u-icon>
                  <text class="rc-meta-val">{{ item.storeDealer || '-' }}</text>
                </view>
                <text class="rc-meta-sep">|</text>
                <view class="rc-meta-item">
                  <u-icon name="man-add" size="18" color="#86909C"></u-icon>
                  <text class="rc-meta-val">{{ item.creatorUserName || '-' }}</text>
                </view>
              </view>
              <text class="rc-time">{{ formatTimeShort(item.createTime) }}</text>
            </view>

            <view class="rc-remark" v-if="item.remark">
              <u-icon name="edit-pen" size="18" color="#C9CDD4"></u-icon>
              <text class="rc-remark-text">{{ item.remark }}</text>
            </view>
          </view>
        </view>
        <u-empty v-else mode="data" text="暂无开单记录" :marginTop="40"></u-empty>
      </view>

      <view v-if="currentTab === 2" class="tab-panel">
        <view v-if="owedPackageList.length > 0" class="record-list">
          <view v-for="pkg in owedPackageList" :key="pkg.packageId" class="record-card rc-owed-card">
            <view class="rc-header">
              <view class="rc-header-left">
                <u-icon name="file-text" size="28" color="#F53F3F"></u-icon>
                <text class="rc-no">{{ pkg.packageName || pkg.packageNo }}</text>
              </view>
              <view class="rc-owed-badge">欠¥{{ Number(pkg.owedAmount || 0).toFixed(2) }}</view>
            </view>

            <view class="rc-items rc-owed-info">
              <view class="rc-item-row" style="padding: 8rpx 16rpx;">
                <u-icon name="rmb-circle" size="22" color="#86909C"></u-icon>
                <text class="rc-item-name">成交 ¥{{ Number(pkg.totalAmount || 0).toFixed(2) }}</text>
              </view>
              <view class="rc-item-row" style="padding: 8rpx 16rpx;">
                <u-icon name="checkmark-circle" size="22" color="#00B42A"></u-icon>
                <text class="rc-item-name">已付 ¥{{ Number(pkg.paidAmount || 0).toFixed(2) }}</text>
              </view>
            </view>

            <view class="rc-divider"></view>

            <view class="rc-action-row">
              <view class="rc-repay-btn" @click="openRepayPopup(pkg)">
                <u-icon name="red-packet" size="24" color="#fff"></u-icon>
                <text class="rc-repay-text">还款</text>
              </view>
            </view>

            <view class="rc-footer">
              <u-icon name="clock" size="18" color="#C9CDD4"></u-icon>
              <text class="rc-time">{{ formatTimeShort(pkg.createTime) }}</text>
            </view>
          </view>
        </view>
        <u-empty v-else mode="data" text="暂无欠款记录" :marginTop="40"></u-empty>

        <view v-if="repaymentList.length > 0" class="repay-section">
          <view class="repay-section-title">
            <u-icon name="list" size="16" color="#3D6DF7"></u-icon>
            <text class="section-label">还款记录</text>
          </view>
          <view class="record-list">
            <view v-for="item in repaymentList" :key="item.repaymentId" class="record-card rc-repay-card" @click="openRepayDetailPopup(item)">
              <view class="rc-header">
                <view class="rc-header-left">
                  <u-icon name="red-packet-fill" size="28" color="#3D6DF7"></u-icon>
                  <text class="rc-no">¥{{ Number(item.repaymentAmount || 0).toFixed(2) }}</text>
                </view>
                <text class="rc-audit-tag" :class="getRepaymentStatusClass(item.status)">{{ getRepaymentStatusName(item.status) }}</text>
              </view>

              <view class="rc-repay-info">
                <view class="rc-repay-row">
                  <text class="rc-repay-label">套餐</text>
                  <text class="rc-repay-value">{{ item.packageName || '-' }}</text>
                </view>
                <view class="rc-repay-row">
                  <text class="rc-repay-label">方式</text>
                  <text class="rc-repay-value">{{ getPaymentMethodName(item.paymentMethod) }}</text>
                </view>
              </view>

              <view class="rc-divider"></view>

              <view class="rc-repay-footer">
                <text class="rc-time">{{ formatTimeShort(item.createTime) }}</text>
                <view class="rc-repay-actions" v-if="item.status === '0' && checkPermi('business:sales:repaymentAudit')">
                  <view class="rc-action-btn rc-btn-pass" @click.stop="handleAuditPass(item.repaymentId)">
                    <u-icon name="checkmark" size="14" color="#fff"></u-icon>
                    <text>通过</text>
                  </view>
                  <view class="rc-action-btn rc-btn-reject" @click.stop="openRejectPopup(item.repaymentId)">
                    <u-icon name="close" size="14" color="#fff"></u-icon>
                    <text>驳回</text>
                  </view>
                  <view class="rc-action-btn rc-btn-cancel" @click.stop="handleCancelRepayment(item.repaymentId)">
                    <u-icon name="trash" size="14" color="#86909C"></u-icon>
                    <text>取消</text>
                  </view>
                </view>
              </view>
            </view>
          </view>
        </view>
      </view>
    </view>

    <u-popup :show="showCardItemSearch" mode="bottom" round="16" @close="closeCardItemSearch">
      <view class="card-item-search-popup">
        <view class="popup-header">
          <text class="popup-title">选择卡项</text>
          <view class="popup-close" @click="closeCardItemSearch">
            <u-icon name="close" size="20" color="#86909C"></u-icon>
          </view>
        </view>
        <view class="popup-body">
          <view class="search-bar">
            <u-search v-model="cardItemKeyword" placeholder="搜索卡项名称" :showAction="false" @search="doSearchCardItem" @change="onCardItemKeywordChange"></u-search>
          </view>
          <view class="card-item-list">
            <view v-for="item in cardItemSearchResults" :key="item.cardItemId" class="card-item-option" @click="selectCardItem(item)">
              <view class="card-item-info">
                <text class="card-item-name">{{ item.cardItemName }}</text>
                <text class="card-item-meta">{{ item.defaultQuantity || 1 }}次 · ¥{{ item.suggestedPrice || 0 }}</text>
              </view>
              <u-icon name="plus-circle" size="22" color="#3D6DF7"></u-icon>
            </view>
            <u-empty v-if="cardItemSearchResults.length === 0 && cardItemKeyword" mode="search" text="未找到卡项" :marginTop="20"></u-empty>
          </view>
        </view>
      </view>
    </u-popup>

    <!-- 销售人/管理人多选员工弹窗（zIndex 高于还款弹窗，避免被还款弹窗遮挡） -->
    <u-popup :show="showEmployeeSelect" mode="bottom" round="16" :zIndex="10090" @close="showEmployeeSelect = false">
      <view class="card-item-search-popup">
        <view class="popup-header">
          <text class="popup-title">{{ employeeSelectTitle }}</text>
          <view class="popup-close" @click="showEmployeeSelect = false">
            <u-icon name="close" size="20" color="#86909C"></u-icon>
          </view>
        </view>
        <view class="popup-body" @touchmove.stop>
          <view class="search-bar">
            <u-search v-model="employeeKeyword" placeholder="搜索员工姓名" :showAction="false"></u-search>
          </view>
          <scroll-view scroll-y class="card-item-list list-scroll">
            <view
              v-for="u in filteredEmployeeOptions"
              :key="u.userId"
              class="card-item-option"
              @click="toggleEmployee(u)"
            >
              <view class="card-item-info">
                <text class="card-item-name">{{ u.nick_name || u.nickName || u.userName || '未设置姓名' }}</text>
              </view>
              <u-icon v-if="isEmployeeSelected(u.userId)" name="checkmark-circle-fill" size="22" color="#3D6DF7"></u-icon>
              <view v-else class="radio-empty"></view>
            </view>
            <u-empty v-if="filteredEmployeeOptions.length === 0" mode="search" text="未找到员工" :marginTop="20"></u-empty>
          </scroll-view>
          <view style="padding: 20rpx 30rpx 40rpx;">
            <u-button type="primary" text="确定" @click="confirmEmployeeSelect" :customStyle="{ borderRadius: '12rpx', height: '84rpx' }"></u-button>
          </view>
        </view>
      </view>
    </u-popup>

    <!-- 所属部门选择弹窗（支持搜索；zIndex 高于还款弹窗，避免被还款弹窗遮挡） -->
    <u-popup :show="showDeptSelect" mode="bottom" round="16" :zIndex="10090" @close="showDeptSelect = false">
      <view class="card-item-search-popup">
        <view class="popup-header">
          <text class="popup-title">选择所属部门</text>
          <view class="popup-close" @click="showDeptSelect = false">
            <u-icon name="close" size="20" color="#86909C"></u-icon>
          </view>
        </view>
        <view class="popup-body" @touchmove.stop>
          <view class="search-bar">
            <u-search v-model="deptKeyword" placeholder="搜索部门名称" :showAction="false"></u-search>
          </view>
          <scroll-view scroll-y class="card-item-list list-scroll">
            <view
              v-for="d in filteredDeptOptions"
              :key="d.deptId"
              class="card-item-option"
              @click="selectDept(d)"
            >
              <view class="card-item-info">
                <text class="card-item-name">{{ d.deptName }}</text>
              </view>
              <u-icon v-if="(deptSelectTarget === 'repay' ? repayDeptId : orderDeptId) === d.deptId" name="checkmark-circle-fill" size="22" color="#3D6DF7"></u-icon>
              <view v-else class="radio-empty"></view>
            </view>
            <u-empty v-if="filteredDeptOptions.length === 0" mode="search" text="未找到部门" :marginTop="20"></u-empty>
          </scroll-view>
        </view>
      </view>
    </u-popup>

    <u-popup :show="showRepayPopup" mode="bottom" round="16" @close="closeRepayPopup">
      <view class="repay-popup">
        <view class="popup-header">
          <text class="popup-title">还款</text>
          <view class="popup-close" @click="closeRepayPopup">
            <u-icon name="close" size="20" color="#86909C"></u-icon>
          </view>
        </view>
        <view class="popup-body" @touchmove.stop>
          <scroll-view scroll-y class="popup-scroll">
          <view class="repay-info-row">
            <text class="repay-label">套餐名称</text>
            <text class="repay-value">{{ selectedPackage?.packageName || '-' }}</text>
          </view>
          <view class="repay-info-row">
            <text class="repay-label">欠款金额</text>
            <text class="repay-value owed">¥{{ Number(selectedPackage?.owedAmount || 0).toFixed(2) }}</text>
          </view>
          <view class="repay-info-row">
            <text class="repay-label">还款金额</text>
            <view class="repay-input-wrap">
              <text class="currency">¥</text>
              <input class="repay-input" type="digit" v-model="repayAmount" placeholder="请输入还款金额" />
            </view>
          </view>
          <view class="repay-info-row">
            <text class="repay-label">支付方式</text>
            <view class="payment-methods">
              <view v-for="method in paymentMethods" :key="method.value" class="method-tag" :class="{ active: selectedPaymentMethod === method.value }" @click="selectedPaymentMethod = method.value">
                <text>{{ method.label }}</text>
              </view>
            </view>
          </view>
          <view class="repay-info-row" @click="openDeptSelect('repay')">
            <text class="repay-label">所属部门</text>
            <view class="repay-picker-row">
              <text class="repay-value" :style="repayDeptName ? '' : 'color: #86909C'">{{ repayDeptName || '搜索选择部门' }}</text>
              <u-icon name="arrow-right" size="14" color="#86909C"></u-icon>
            </view>
          </view>
          <view class="repay-info-row" @click="openEmployeeSelect('repaySalesperson')">
            <text class="repay-label">销售人</text>
            <view class="repay-picker-row">
              <text class="repay-value" :style="repaySalespersonIds.length ? '' : 'color: #86909C'">{{ getEmployeeNamesByIds(repaySalespersonIds) || '搜索选择销售人' }}</text>
              <u-icon name="arrow-right" size="14" color="#86909C"></u-icon>
            </view>
          </view>
          <view class="repay-info-row" @click="openEmployeeSelect('repayManager')">
            <text class="repay-label">管理人</text>
            <view class="repay-picker-row">
              <text class="repay-value" :style="repayManagerIds.length ? '' : 'color: #86909C'">{{ getEmployeeNamesByIds(repayManagerIds) || '搜索选择管理人（选填）' }}</text>
              <u-icon name="arrow-right" size="14" color="#86909C"></u-icon>
            </view>
          </view>
          <view class="repay-info-row">
            <text class="repay-label">备注</text>
            <u-textarea v-model="repayRemark" placeholder="请输入备注" :maxlength="200" height="60"></u-textarea>
          </view>
          </scroll-view>
        </view>
        <view class="popup-actions">
          <u-button v-if="checkPermi('business:sales:repayment')" type="primary" text="确认还款" :loading="repaySubmitting" @click="submitRepay"></u-button>
        </view>
      </view>
    </u-popup>

    <u-popup :show="showRepayDetailPopup" mode="bottom" round="16" @close="closeRepayDetailPopup">
      <view class="repay-popup">
        <view class="popup-header">
          <text class="popup-title">还款详情</text>
          <view class="popup-close" @click="closeRepayDetailPopup">
            <u-icon name="close" size="20" color="#86909C"></u-icon>
          </view>
        </view>
        <view class="popup-body" @touchmove.stop>
          <scroll-view scroll-y class="popup-scroll">
          <view class="repay-info-row">
            <text class="repay-label">还款金额</text>
            <text class="repay-value" style="color: #3D6DF7; font-weight: 700;">¥{{ Number(repayDetail?.repaymentAmount || 0).toFixed(2) }}</text>
          </view>
          <view class="repay-info-row">
            <text class="repay-label">支付方式</text>
            <text class="repay-value">{{ getPaymentMethodName(repayDetail?.paymentMethod) }}</text>
          </view>
          <view class="repay-info-row">
            <text class="repay-label">审核状态</text>
            <text class="rc-audit-tag" :class="getRepaymentStatusClass(repayDetail?.status)">{{ getRepaymentStatusName(repayDetail?.status) }}</text>
          </view>
          <view class="repay-info-row">
            <text class="repay-label">套餐名称</text>
            <text class="repay-value">{{ repayDetail?.packageName || '-' }}</text>
          </view>
          <view class="repay-info-row">
            <text class="repay-label">创建时间</text>
            <text class="repay-value">{{ formatTime(repayDetail?.createTime) }}</text>
          </view>
          <view class="repay-info-row" v-if="repayDetail?.auditUserName">
            <text class="repay-label">审核人</text>
            <text class="repay-value">{{ repayDetail.auditUserName }}</text>
          </view>
          <view class="repay-info-row" v-if="repayDetail?.auditTime">
            <text class="repay-label">审核时间</text>
            <text class="repay-value">{{ formatTime(repayDetail.auditTime) }}</text>
          </view>
          <view class="repay-info-row" v-if="repayDetail?.auditRemark">
            <text class="repay-label">审核备注</text>
            <text class="repay-value" style="color: #F53F3F;">{{ repayDetail.auditRemark }}</text>
          </view>
          <view class="repay-info-row" v-if="repayDetail?.remark">
            <text class="repay-label">备注</text>
            <text class="repay-value">{{ repayDetail.remark }}</text>
          </view>
          </scroll-view>
        </view>
        <view class="popup-actions" v-if="repayDetail?.status === '0' && checkPermi('business:sales:repaymentAudit')">
          <view class="detail-action-row">
            <u-button type="success" text="通过" @click="handleAuditPass(repayDetail.repaymentId); closeRepayDetailPopup()"></u-button>
            <u-button type="error" text="驳回" @click="closeRepayDetailPopup(); openRejectPopup(repayDetail.repaymentId)"></u-button>
            <u-button type="info" text="取消" plain @click="handleCancelRepayment(repayDetail.repaymentId); closeRepayDetailPopup()"></u-button>
          </view>
        </view>
      </view>
    </u-popup>

    <u-popup :show="showRejectPopup" mode="center" round="16" @close="showRejectPopup = false">
      <view class="reject-popup">
        <view class="popup-header">
          <text class="popup-title">驳回原因</text>
          <view class="popup-close" @click="showRejectPopup = false">
            <u-icon name="close" size="20" color="#86909C"></u-icon>
          </view>
        </view>
        <view class="popup-body">
          <u-textarea v-model="rejectReason" placeholder="请输入驳回原因" :maxlength="200" height="80"></u-textarea>
        </view>
        <view class="popup-actions">
          <u-button type="error" text="确认驳回" @click="handleAuditReject"></u-button>
        </view>
      </view>
    </u-popup>
  </view>
</template>

<script setup>
/**
 * @description 销售订单页 - 开单/开单记录/还款
 * @description 支持为客户创建销售订单（含品项、金额计算）、查看历史订单、
 * 欠款套餐还款（支持多种支付方式），自动计算单次价和欠款金额
 */
import { ref, computed, onMounted } from 'vue'
import { getCustomer } from '@/api/business/customer'
import { addSalesOrder, listSalesOrder } from '@/api/business/salesOrder'
import { getOwedPackages, addRepayment, listRepayment, auditRepayment, cancelRepayment } from '@/api/business/repayment'
import { searchCardItem, listCardItem } from '@/api/business/cardItem'
import { getConfigKey } from '@/api/system/config'
import { listUser, deptTreeSelect } from '@/api/system/user'
import { useUserStore } from '@/store/modules/user'
import { usePaymentMethod } from '@/composables/usePaymentMethod'
import { checkPermi } from '@/utils/permission'

const currentTab = ref(0)
/** Tab列表，有欠款时动态添加"还欠款"标签 */
const tabList = computed(() => {
  const tabs = [{ name: '开单' }, { name: '开单记录' }]
  if (owedPackageList.value.length > 0) tabs.push({ name: '还欠款' })
  return tabs
})
const customerInfo = ref(null)
const orderList = ref([])
// const operationList = ref([])
const owedPackageList = ref([])
const submitting = ref(false)
const customerId = ref('')
const storeId = ref('')
const storeName = ref('')
const enterpriseName = ref('')

const orderPackageName = ref('')
const orderItems = ref([
  { cardItemId: null, productName: '', quantity: 1, dealAmount: 0, paymentDetails: [{ method: 'cash', amount: '' }] }
])
const orderRemark = ref('')
const orderCustomerFeedback = ref('')
const orderStoreDealer = ref('')
// 归属与备注折叠面板（默认收起，摘要行展示已填状态）
const showMoreFields = ref(false)
const orderTime = ref('')
const orderTimeValue = ref(Date.now())
const showTimePicker = ref(false)

// 销售人/管理人（多选员工）
const orderSalespersonIds = ref([])
const orderManagerIds = ref([])
const employeeOptions = ref([])
const showEmployeeSelect = ref(false)
const employeeSelectTarget = ref('salesperson')
const employeeKeyword = ref('')

// 所属部门（支持搜索，换部门清理不匹配人员）
const orderDeptId = ref('')
const deptOptions = ref([])
const showDeptSelect = ref(false)
const deptSelectTarget = ref('order') // 'order' | 'repay'
const deptKeyword = ref('')

// 还款归属（默认带出原欠款订单数据，可修改）
const repayDeptId = ref('')
const repayDeptName = ref('')
const repaySalespersonIds = ref([])
const repayManagerIds = ref([])

const employeeSelectTitle = computed(() => {
  const map = { salesperson: '选择销售人', manager: '选择管理人', repaySalesperson: '选择销售人', repayManager: '选择管理人' }
  return map[employeeSelectTarget.value] || '选择员工'
})

// 当前员工弹窗对应的部门与已选列表
const currentTargetDeptId = computed(() => {
  return employeeSelectTarget.value === 'repaySalesperson' || employeeSelectTarget.value === 'repayManager'
    ? repayDeptId.value : orderDeptId.value
})

function currentTargetList() {
  switch (employeeSelectTarget.value) {
    case 'manager': return orderManagerIds
    case 'repaySalesperson': return repaySalespersonIds
    case 'repayManager': return repayManagerIds
    default: return orderSalespersonIds
  }
}

// 员工多选按部门过滤：非当前部门的隐藏（已选中的保留）
const filteredEmployeeOptions = computed(() => {
  const kw = employeeKeyword.value.trim()
  const deptId = currentTargetDeptId.value
  const selected = currentTargetList().value || []
  return employeeOptions.value.filter(u => {
    const du = u.deptId ?? (u.dept ? u.dept.deptId : undefined)
    const deptOk = !deptId || selected.includes(u.userId) || du === undefined || du === null || du === '' || String(du) === String(deptId)
    const kwOk = !kw || (u.nick_name || u.nickName || u.userName || '').includes(kw)
    return deptOk && kwOk
  })
})

// 部门选项（搜索过滤）
const filteredDeptOptions = computed(() => {
  const kw = deptKeyword.value.trim()
  if (!kw) return deptOptions.value
  return deptOptions.value.filter(d => (d.deptName || '').includes(kw))
})

function loadDeptList() {
  deptTreeSelect().then(res => {
    deptOptions.value = flattenDeptTree(res.data || [])
    // 所属部门默认登录用户部门（按部门名匹配，匹配不到留空由后端按登录人补）
    if (!orderDeptId.value && userStore.deptName) {
      const d = deptOptions.value.find(x => x.deptName === userStore.deptName)
      if (d) orderDeptId.value = d.deptId
    }
  }).catch(() => {})
}

function flattenDeptTree(nodes, out = []) {
  (nodes || []).forEach(n => {
    out.push({ deptId: n.id, deptName: n.label })
    if (n.children && n.children.length) flattenDeptTree(n.children, out)
  })
  return out
}

function getDeptNameById(deptId) {
  const d = deptOptions.value.find(x => String(x.deptId) === String(deptId))
  return d ? d.deptName : ''
}

function openDeptSelect(target) {
  deptSelectTarget.value = target
  deptKeyword.value = ''
  showDeptSelect.value = true
}

// 换部门时清掉不属于该部门的销售人/管理人（部门未知的保留）
function filterByDept(ids, deptId) {
  if (!deptId) return ids || []
  return (ids || []).filter(id => {
    const u = employeeOptions.value.find(x => x.userId === id)
    const du = u ? (u.deptId ?? (u.dept ? u.dept.deptId : undefined)) : undefined
    return du === undefined || du === null || du === '' || String(du) === String(deptId)
  })
}

function selectDept(d) {
  if (deptSelectTarget.value === 'repay') {
    repayDeptId.value = d.deptId
    repayDeptName.value = d.deptName
    repaySalespersonIds.value = filterByDept(repaySalespersonIds.value, d.deptId)
    repayManagerIds.value = filterByDept(repayManagerIds.value, d.deptId)
  } else {
    orderDeptId.value = d.deptId
    orderSalespersonIds.value = filterByDept(orderSalespersonIds.value, d.deptId)
    orderManagerIds.value = filterByDept(orderManagerIds.value, d.deptId)
  }
  showDeptSelect.value = false
}

function loadEmployeeList() {
  listUser({ pageSize: 200 }).then(res => {
    employeeOptions.value = res.rows || []
    // 销售人默认当前登录用户（补进选项保证回显）
    const uid = userStore.id
    if (uid) {
      if (!employeeOptions.value.some(u => u.userId === uid)) {
        employeeOptions.value.unshift({ userId: uid, nickName: userStore.nickName || '', userName: '' })
      }
      orderSalespersonIds.value = [uid]
    }
  }).catch(() => {})
}

function openEmployeeSelect(target) {
  employeeSelectTarget.value = target
  employeeKeyword.value = ''
  showEmployeeSelect.value = true
}

function isEmployeeSelected(userId) {
  return (currentTargetList().value || []).includes(userId)
}

function toggleEmployee(u) {
  const list = currentTargetList()
  const idx = list.value.indexOf(u.userId)
  if (idx >= 0) list.value.splice(idx, 1)
  else list.value.push(u.userId)
}

function confirmEmployeeSelect() {
  showEmployeeSelect.value = false
}

// 按ID列表取员工姓名，逗号拼接
function getEmployeeNamesByIds(userIds) {
  return (userIds || [])
    .map(id => {
      const u = employeeOptions.value.find(x => x.userId === id)
      return u ? (u.nick_name || u.nickName || u.userName || '') : ''
    })
    .filter(Boolean)
    .join(',')
}

function getSelectedEmployeeNames(target) {
  return getEmployeeNamesByIds(target === 'salesperson' ? orderSalespersonIds.value : orderManagerIds.value)
}

const packageQuantityEditable = ref(true)
const packageDealAmountEditable = ref(true)
const packagePaidAmountEditable = ref(true)
const allowOwed = ref(true)
const allowTimeModify = ref(true)

const showCardItemSearch = ref(false)
const cardItemSearchIndex = ref(-1)
const cardItemKeyword = ref('')
const cardItemSearchResults = ref([])
let cardItemSearchTimer = null

// ==================== 卡项使用频次（localStorage） ====================
const CARD_ITEM_FREQ_KEY = 'cardItemFrequency'

function getCardItemFrequency() {
  try {
    return JSON.parse(uni.getStorageSync(CARD_ITEM_FREQ_KEY) || '{}')
  } catch { return {} }
}

function updateCardItemFrequency(cardItemId, cardItemName) {
  const freq = getCardItemFrequency()
  if (!freq[cardItemId]) {
    freq[cardItemId] = { cardItemId, cardItemName, count: 0 }
  }
  freq[cardItemId].count += 1
  freq[cardItemId].cardItemName = cardItemName
  uni.setStorageSync(CARD_ITEM_FREQ_KEY, JSON.stringify(freq))
}

function getFrequentCardItems(limit = 20) {
  const freq = getCardItemFrequency()
  return Object.values(freq).sort((a, b) => b.count - a.count).slice(0, limit)
}

/** 所有品项成交金额合计 */
const totalDealAmount = computed(() => orderItems.value.reduce((sum, item) => sum + (parseFloat(item.dealAmount) || 0), 0))
/** 所有品项实付金额合计（付款明细之和，与品项显示及提交口径一致） */
const totalPaidAmount = computed(() => orderItems.value.reduce((sum, item) => sum + getDetailPaidAmount(item), 0))
/** 所有品项欠款金额合计（成交-实付） */
const totalOwedAmount = computed(() => totalDealAmount.value - totalPaidAmount.value)

/** 归属与备注收起时的摘要文本（部门·销售人·管理人·已填标记） */
const moreSummaryText = computed(() => {
  const parts = [getDeptNameById(orderDeptId.value) || '未选部门', getSelectedEmployeeNames('salesperson') || '未选销售人']
  const mgr = getSelectedEmployeeNames('manager')
  if (mgr) parts.push(mgr)
  const tags = []
  if (orderStoreDealer.value) tags.push('成交人')
  if (orderCustomerFeedback.value) tags.push('反馈')
  if (orderRemark.value) tags.push('备注')
  if (tags.length) parts.push(tags.join('/') + '已填')
  return parts.join(' · ')
})

/** 计算品项单次价：成交金额÷次数 */
function calcUnitPrice(item) {
  const qty = parseInt(item.quantity) || 0
  const deal = parseFloat(item.dealAmount) || 0
  if (qty <= 0) return '0.00'
  return (deal / qty).toFixed(2)
}

/** 触发品项金额响应式更新（computed自动重算） */
function calcItemAuto(index) {
}

/** 添加一个空白品项行 */
function addOrderItemRow() {
  orderItems.value.push({ cardItemId: null, productName: '', quantity: 1, dealAmount: 0, paymentMethod: 'cash', paymentDetails: [{ method: 'cash', amount: '' }] })
}

async function openCardItemSearch(index) {
  cardItemSearchIndex.value = index
  cardItemKeyword.value = ''
  showCardItemSearch.value = true
  // 默认加载常用卡项
  await loadDefaultCardItems()
}

function closeCardItemSearch() {
  showCardItemSearch.value = false
  cardItemSearchIndex.value = -1
}

function onCardItemKeywordChange(val) {
  if (cardItemSearchTimer) clearTimeout(cardItemSearchTimer)
  cardItemSearchTimer = setTimeout(() => { doSearchCardItem() }, 500)
}

async function loadDefaultCardItems() {
  try {
    const res = await listCardItem({ pageNum: 1, pageSize: 20 })
    const data = res.data || res
    const items = data.rows || data || []
    const freqMap = getCardItemFrequency()
    cardItemSearchResults.value = items.sort((a, b) => {
      const freqA = freqMap[a.cardItemId]?.count || 0
      const freqB = freqMap[b.cardItemId]?.count || 0
      if (freqA > 0 && freqB > 0) return freqB - freqA
      if (freqA > 0) return -1
      if (freqB > 0) return 1
      return 0
    })
  } catch (e) { console.error('加载卡项列表失败:', e) }
}

async function doSearchCardItem() {
  if (!cardItemKeyword.value) {
    await loadDefaultCardItems()
    return
  }
  try {
    const res = await searchCardItem(cardItemKeyword.value)
    cardItemSearchResults.value = res.data || []
  } catch (e) { console.error('搜索卡项失败:', e) }
}

function selectCardItem(cardItem) {
  const index = cardItemSearchIndex.value
  if (index >= 0 && index < orderItems.value.length) {
    const item = orderItems.value[index]
    item.cardItemId = cardItem.cardItemId
    item.productName = cardItem.cardItemName
    item.quantity = cardItem.defaultQuantity || 1
    item.dealAmount = cardItem.suggestedPrice || 0
    // 选卡项后同步默认现金付款金额=成交金额（无金额时留空，避免显示0需手动删除）
    const autoAmount = parseFloat(item.dealAmount) > 0 ? parseFloat(item.dealAmount) : ''
    if (item.paymentDetails && item.paymentDetails.length === 1 && item.paymentDetails[0].method === 'cash') {
      item.paymentDetails[0].amount = autoAmount
    } else {
      item.paymentDetails = [{ method: 'cash', amount: autoAmount }]
    }
  }
  // 记录使用频次
  updateCardItemFrequency(cardItem.cardItemId, cardItem.cardItemName)
  closeCardItemSearch()
}

/** 删除指定品项行 */
function removeOrderItem(index) {
  orderItems.value.splice(index, 1)
}

/** 支付方式选项：统一从字典 biz_payment_method 加载（与 Web 端一致），还款抽屉与开单品项共用 */
const { paymentMethods, loadPaymentMethods, getPaymentMethodName: dictPaymentMethodName } = usePaymentMethod()
const userStore = useUserStore()
const selectedPaymentMethod = ref('cash')
const orderPaymentMethods = paymentMethods

const showRepayPopup = ref(false)
const selectedPackage = ref(null)
const repayAmount = ref('')
const repayRemark = ref('')
const repaySubmitting = ref(false)

const repaymentList = ref([])
const showRepayDetailPopup = ref(false)
const repayDetail = ref(null)
const showRejectPopup = ref(false)
const rejectRepaymentId = ref(null)
const rejectReason = ref('')

/** Tab切换处理，切换到记录或还款时加载对应数据 */
function onTabChange(e) {
  currentTab.value = e.index
  if (e.index === 1) loadOrders()
  if (e.index === 2) { loadOwedPackages(); loadRepaymentList() }
}

/** 加载客户信息，成功后自动加载欠款列表 */
async function loadCustomer() {
  if (!customerId.value) return
  try {
    const response = await getCustomer(customerId.value)
    customerInfo.value = response.data || response
    loadOwedPackages()
  } catch (e) { console.error('加载客户失败:', e) }
}

/** 加载客户历史订单列表 */
async function loadOrders() {
  if (!customerId.value) return
  try {
    const response = await listSalesOrder({ customerId: customerId.value, pageNum: 1, pageSize: 50 })
    const data = response.data || response
    orderList.value = data.rows || []
  } catch (e) { console.error('加载订单失败:', e) }
}

// async function loadOperations() {
//   if (!customerId.value) return
//   try {
//     const response = await listOperation({ customerId: customerId.value, pageNum: 1, pageSize: 50 })
//     const data = response.data || response
//     operationList.value = data.rows || []
//   } catch (e) { console.error('加载操作记录失败:', e) }
// }

/** 加载客户欠款套餐列表，无欠款时自动切回开单Tab */
async function loadOwedPackages() {
  if (!customerId.value) return
  try {
    const response = await getOwedPackages(customerId.value)
    const data = response.data || response
    owedPackageList.value = Array.isArray(data) ? data : []
    if (owedPackageList.value.length === 0 && currentTab.value === 2) {
      currentTab.value = 0
    }
  } catch (e) { console.error('加载欠款列表失败:', e) }
}

/** 加载客户还款记录列表 */
async function loadRepaymentList() {
  if (!customerId.value) return
  try {
    const response = await listRepayment({ customerId: customerId.value, pageNum: 1, pageSize: 100 })
    const data = response.data || response
    repaymentList.value = data.rows || []
  } catch (e) { console.error('加载还款记录失败:', e) }
}

/** 还款审核状态名称映射 */
function getRepaymentStatusName(status) {
  const map = { '0': '待审核', '1': '已通过', '2': '已驳回', '3': '已取消' }
  return map[status] || '未知'
}

/** 还款审核状态样式类名映射 */
function getRepaymentStatusClass(status) {
  const map = { '0': 'audit-pending', '1': 'audit-pass', '2': 'audit-reject', '3': 'audit-cancel' }
  return map[status] || ''
}

/** 审核通过还款 */
async function handleAuditPass(repaymentId) {
  try {
    await auditRepayment({ repaymentId, auditStatus: '1' })
    uni.showToast({ title: '审核通过', icon: 'success' })
    loadRepaymentList()
    loadOwedPackages()
  } catch (e) {
    console.error('审核失败:', e)
    uni.showToast({ title: '审核失败', icon: 'none' })
  }
}

/** 打开驳回弹窗 */
function openRejectPopup(repaymentId) {
  rejectRepaymentId.value = repaymentId
  rejectReason.value = ''
  showRejectPopup.value = true
}

/** 确认驳回还款 */
async function handleAuditReject() {
  if (!rejectReason.value.trim()) {
    uni.showToast({ title: '请输入驳回原因', icon: 'none' })
    return
  }
  try {
    await auditRepayment({ repaymentId: rejectRepaymentId.value, auditStatus: '2', auditRemark: rejectReason.value })
    uni.showToast({ title: '已驳回', icon: 'success' })
    showRejectPopup.value = false
    loadRepaymentList()
    loadOwedPackages()
  } catch (e) {
    console.error('驳回失败:', e)
    uni.showToast({ title: '驳回失败', icon: 'none' })
  }
}

/** 取消还款 */
async function handleCancelRepayment(repaymentId) {
  uni.showModal({
    title: '提示',
    content: '确认取消该还款记录？',
    success: async (res) => {
      if (res.confirm) {
        try {
          await cancelRepayment(repaymentId)
          uni.showToast({ title: '已取消', icon: 'success' })
          loadRepaymentList()
          loadOwedPackages()
        } catch (e) {
          console.error('取消失败:', e)
          uni.showToast({ title: '取消失败', icon: 'none' })
        }
      }
    }
  })
}

/** 打开还款详情弹窗 */
function openRepayDetailPopup(item) {
  repayDetail.value = item
  showRepayDetailPopup.value = true
}

/** 关闭还款详情弹窗 */
function closeRepayDetailPopup() {
  showRepayDetailPopup.value = false
  repayDetail.value = null
}

/** 打开还款弹窗，初始化还款表单 */
function openRepayPopup(pkg) {
  selectedPackage.value = pkg
  repayAmount.value = ''
  selectedPaymentMethod.value = paymentMethods.value[0]?.value || 'cash'
  repayRemark.value = ''
  // 默认带出原欠款订单的部门/销售人/管理人，可修改；缺失时回退登录人
  const splitIds = s => (s ? String(s).split(',').filter(Boolean).map(Number) : [])
  repayDeptId.value = pkg.deptId ?? ''
  repayDeptName.value = pkg.deptName || getDeptNameById(repayDeptId.value) || ''
  const spIds = splitIds(pkg.salespersonIds)
  repaySalespersonIds.value = spIds.length ? spIds : (userStore.id ? [userStore.id] : [])
  repayManagerIds.value = splitIds(pkg.managerIds)
  // 原单人员可能不在员工列表中，按ids/names配对补进选项保证回显
  mergeEmployeeOptions(repaySalespersonIds.value, pkg.salespersonNames)
  mergeEmployeeOptions(repayManagerIds.value, pkg.managerNames)
  showRepayPopup.value = true
}

function mergeEmployeeOptions(ids, namesStr) {
  const names = String(namesStr ?? '').split(',')
  ;(ids || []).forEach((id, idx) => {
    if (!employeeOptions.value.some(u => u.userId === id)) {
      employeeOptions.value.push({ userId: id, nickName: names[idx] || ('员工' + id) })
    }
  })
}

/** 关闭还款弹窗并清空选中套餐 */
function closeRepayPopup() {
  showRepayPopup.value = false
  selectedPackage.value = null
}

/** 提交还款，校验金额有效性后调用接口，成功后刷新欠款列表 */
async function submitRepay() {
  if (!selectedPackage.value) return
  const amount = parseFloat(repayAmount.value)
  if (!amount || amount <= 0) {
    uni.showToast({ title: '请输入有效的还款金额', icon: 'none' })
    return
  }
  if (amount > Number(selectedPackage.value.owedAmount || 0)) {
    uni.showToast({ title: '还款金额不能超过欠款金额', icon: 'none' })
    return
  }

  repaySubmitting.value = true
  try {
    await addRepayment({
      customerId: customerId.value,
      customerName: customerInfo.value?.customerName || '',
      packageId: selectedPackage.value.packageId,
      packageNo: selectedPackage.value.packageNo,
      packageName: selectedPackage.value.packageName,
      orderId: selectedPackage.value.orderId,
      orderNo: selectedPackage.value.orderNo,
      deptId: repayDeptId.value,
      deptName: repayDeptName.value || getDeptNameById(repayDeptId.value),
      salespersonIds: repaySalespersonIds.value.join(','),
      salespersonNames: getEmployeeNamesByIds(repaySalespersonIds.value),
      managerIds: repayManagerIds.value.join(','),
      managerNames: getEmployeeNamesByIds(repayManagerIds.value),
      repaymentAmount: amount,
      repaymentType: '1',
      paymentMethod: selectedPaymentMethod.value,
      remark: repayRemark.value,
      enterpriseId: selectedPackage.value.enterpriseId,
      enterpriseName: enterpriseName.value,
      storeId: storeId.value,
      storeName: storeName.value
    })
    uni.showToast({ title: '还款成功', icon: 'success' })
    closeRepayPopup()
    loadOwedPackages()
    loadRepaymentList()
  } catch (e) {
    console.error('还款失败:', e)
    uni.showToast({ title: '还款失败', icon: 'none' })
  } finally {
    repaySubmitting.value = false
  }
}

/** 提交销售订单，校验品项后调用接口，成功后提示欠款金额并重置表单（套餐名称选填） */
async function submitOrder() {
  const validItems = orderItems.value.filter(i => i.productName)
  if (validItems.length === 0) {
    uni.showToast({ title: '请选择品项', icon: 'none' })
    return
  }

  const hasInvalidAmount = validItems.some(i => (parseFloat(i.dealAmount) || 0) <= 0)
  if (hasInvalidAmount) {
    uni.showToast({ title: '请填写成交金额', icon: 'none' })
    return
  }
  // 欠款校验
  if (!allowOwed.value) {
    const hasOwed = validItems.some(i => getDetailOwedAmount(i) > 0.01)
    if (hasOwed) {
      uni.showToast({ title: '系统配置不允许欠款，实付必须等于成交金额', icon: 'none' })
      return
    }
  }

  submitting.value = true
  try {
    await addSalesOrder({
      customerId: customerId.value,
      customerName: customerInfo.value?.customerName || '',
      storeId: storeId.value,
      storeName: storeName.value,
      enterpriseId: customerInfo.value?.enterpriseId || '',
      enterpriseName: enterpriseName.value,
      orderStatus: '0',
      packageName: orderPackageName.value,
      storeDealer: orderStoreDealer.value,
      deptId: orderDeptId.value,
      deptName: getDeptNameById(orderDeptId.value),
      salespersonIds: orderSalespersonIds.value.join(','),
      salespersonNames: getEmployeeNamesByIds(orderSalespersonIds.value),
      managerIds: orderManagerIds.value.join(','),
      managerNames: getEmployeeNamesByIds(orderManagerIds.value),
      orderTime: orderTime.value || '',
      remark: orderRemark.value,
      customerFeedback: orderCustomerFeedback.value,
      items: validItems.map(i => ({
        cardItemId: i.cardItemId,
        productName: i.productName,
        quantity: parseInt(i.quantity) || 1,
        dealAmount: parseFloat(i.dealAmount) || 0,
        paidAmount: getDetailPaidAmount(i),
        paymentMethod: i.paymentDetails[0]?.method || 'cash',
        paymentDetails: i.paymentDetails.filter(d => parseFloat(d.amount) > 0)
      }))
    })

    const owed = totalOwedAmount.value
    if (owed > 0) {
      uni.showToast({ title: `开单成功，欠款¥${owed.toFixed(2)}`, icon: 'success', duration: 2000 })
    } else {
      uni.showToast({ title: '开单成功', icon: 'success' })
    }

    orderPackageName.value = ''
    orderItems.value = [{ cardItemId: null, productName: '', quantity: 1, dealAmount: 0, paymentDetails: [{ method: 'cash', amount: '' }] }]
    orderRemark.value = ''
    orderCustomerFeedback.value = ''
    orderStoreDealer.value = ''
    orderManagerIds.value = []
    orderSalespersonIds.value = userStore.id ? [userStore.id] : []
    orderDeptId.value = (deptOptions.value.find(x => x.deptName === userStore.deptName) || {}).deptId || ''
    setCurrentTime()
  } catch (e) {
    console.error('开单失败:', e)
    uni.showToast({ title: '开单失败: ' + (e.message || '未知错误'), icon: 'none' })
  } finally {
    submitting.value = false
  }
}

/** 订单状态码映射为中文名称 */
function getOrderStatusName(status) {
  const map = { '0': '待确认', '1': '企业已审', '2': '财务已审', '4': '已取消' }
  return map[status] || '未知'
}

function getPaymentMethodName(method) {
  return dictPaymentMethodName(method) || '-'
}

/** 格式化时间为YYYY-MM-DD HH:mm */
function formatTime(time) { if (!time) return ''; return time.substring(0, 16) }
/** 格式化为MM-DD HH:mm简短格式 */
function formatTimeShort(time) { if (!time) return ''; return time.substring(5, 16).replace('-', '-').replace(' ', ' ') }
/** 拨打客户电话 */
function callPhone(phone) { if (!phone) return; uni.makePhoneCall({ phoneNumber: phone }) }

onMounted(() => {
  const pages = getCurrentPages()
  const options = pages[pages.length - 1].options || {}
  customerId.value = options.customerId || ''
  storeId.value = options.storeId || ''
  storeName.value = decodeURIComponent(options.storeName || '')
  enterpriseName.value = decodeURIComponent(options.enterpriseName || '')
  loadCustomer()
  loadSalesConfig()
  loadPaymentMethods()
  loadEmployeeList()
  loadDeptList()
  // 设置默认开单时间为当前时间
  setCurrentTime()
})

// 设置开单时间为当前时间（页面初始化与开单成功后重置共用）
function setCurrentTime() {
  const now = new Date()
  const pad = n => String(n).padStart(2, '0')
  orderTime.value = `${now.getFullYear()}-${pad(now.getMonth()+1)}-${pad(now.getDate())} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`
  orderTimeValue.value = now.getTime()
}

async function loadSalesConfig() {
  try {
    const [qtyRes, dealRes, paidRes, owedRes, timeRes] = await Promise.all([
      getConfigKey('biz.sales.packageQuantityEditable'),
      getConfigKey('biz.sales.packageDealAmountEditable'),
      getConfigKey('biz.sales.packagePaidAmountEditable'),
      getConfigKey('biz.sales.allowOwed'),
      getConfigKey('biz.sales.allowTimeModify')
    ])
    packageQuantityEditable.value = qtyRes.data !== 'false'
    packageDealAmountEditable.value = dealRes.data !== 'false'
    packagePaidAmountEditable.value = paidRes.data !== 'false'
    allowOwed.value = owedRes.data !== 'false'
    allowTimeModify.value = timeRes.data !== 'false'
  } catch (e) {
    // 读取失败时使用默认值
  }
}

function onTimeConfirm(e) {
  const ts = Number(e.value)
  const d = new Date(ts)
  const pad = n => String(n).padStart(2, '0')
  orderTime.value = `${d.getFullYear()}-${pad(d.getMonth()+1)}-${pad(d.getDate())} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`
  showTimePicker.value = false
}

function getDetailPaidAmount(item) {
  return (item.paymentDetails || []).reduce((sum, d) => sum + (parseFloat(d.amount) || 0), 0)
}
function getDetailOwedAmount(item) {
  return (parseFloat(item.dealAmount) || 0) - getDetailPaidAmount(item)
}

function getAvailableMethods(item) {
  const details = item.paymentDetails || []
  const cardCount = details.filter(d => d.method === 'card').length
  // 耗卡最多3个（固定槽位1-3，对应合作门店不同卡种的消耗）；现金、赠送各限一行
  return (orderPaymentMethods.value || []).filter(m => {
    if (m.value === 'card') return cardCount < 3
    return !details.some(d => d.method === m.value)
  })
}

function addPaymentMethod(index, method) {
  if (!orderItems.value[index].paymentDetails) {
    orderItems.value[index].paymentDetails = []
  }
  const details = orderItems.value[index].paymentDetails
  const entry = { method, amount: '' }
  if (method === 'card') {
    // 固定槽位：优先占用最小空闲槽位，删除行后槽位释放可再补（导出按槽位对列）
    const used = details.filter(d => d.method === 'card').map(d => Number(d.slot))
    let slot = 1
    while (used.includes(slot)) slot++
    entry.slot = slot
  }
  details.push(entry)
}

// 付款明细行标签：耗卡按固定槽位显示耗卡1/耗卡2/耗卡3，与导出列一一对应
function getPaymentDetailLabel(detail) {
  if (detail.method === 'card') return '耗卡' + (detail.slot || '')
  return getPaymentMethodName(detail.method)
}

function onDealAmountInput(index) {
  const item = orderItems.value[index]
  if (item.paymentDetails && item.paymentDetails.length === 1 && item.paymentDetails[0].method === 'cash') {
    // 同步现金付款金额=成交金额（无金额时留空，避免显示0需手动删除）
    item.paymentDetails[0].amount = parseFloat(item.dealAmount) > 0 ? parseFloat(item.dealAmount) : ''
  }
  calcItemAuto(index)
}

/** 付款金额输入框聚焦时全选内容，便于直接输入替换 */
function onAmountFocus(e) {
  try {
    if (e && e.target && typeof e.target.select === 'function') e.target.select()
  } catch (err) {}
}
</script>

<style lang="scss" scoped>
page { background-color: #F5F6F8; }
.order-container { display: flex; flex-direction: column;
  :deep(.u-popup) { flex: none !important; }
}

.customer-info { padding: 16rpx 24rpx; background: #fff; border-bottom: 1rpx solid #F2F3F5; }
.info-row { display: flex; align-items: center; gap: 10rpx; margin-bottom: 6rpx; &:last-child { margin-bottom: 0; } }
.customer-name { font-size: 30rpx; font-weight: 600; color: #1D2129; }
.customer-phone { font-size: 26rpx; color: #3D6DF7; margin-left: auto; }
.store-name { font-size: 24rpx; color: #86909C; }

.tab-content { flex: 1; }
.tab-panel { padding: 16rpx 24rpx 40rpx; }
/* 开单面板预留底部固定操作条高度，避免遮挡最后一个卡片 */
.panel-order { padding-bottom: 220rpx; }

.package-name-section { background: #fff; border-radius: 10rpx; padding: 18rpx 20rpx; margin-bottom: 14rpx; border: 1rpx solid #EDEEF2; }
.section-title-row { display: flex; align-items: center; gap: 8rpx; margin-bottom: 10rpx; }
.section-label { font-size: 26rpx; font-weight: 600; color: #1D2129; }
.package-name-input { width: 100%; height: 60rpx; background: #F7F8FA; border-radius: 8rpx; padding: 0 18rpx; font-size: 27rpx; color: #1D2129; box-sizing: border-box; }

.items-section { margin-bottom: 14rpx; }
.section-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12rpx; }
.add-item-btn { display: flex; align-items: center; gap: 6rpx; padding: 8rpx 16rpx; background: #EEF2FF; border-radius: 8rpx; }
.add-item-text { font-size: 24rpx; color: #3D6DF7; font-weight: 500; }

.item-card { background: #fff; border-radius: 10rpx; padding: 16rpx 18rpx; margin-bottom: 12rpx; border: 1rpx solid #EDEEF2; }
.item-card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10rpx; padding-bottom: 8rpx; border-bottom: 1rpx solid #F5F6F7; }
.item-index-wrap { display: flex; align-items: center; gap: 6rpx; }
.item-index { font-size: 25rpx; font-weight: 600; color: #1D2129; }
.item-delete { display: flex; align-items: center; gap: 4rpx; padding: 6rpx 12rpx; background: #FEF2F2; border-radius: 6rpx; }
.delete-text { font-size: 22rpx; color: #F56C6C; }

.item-form { display: flex; flex-direction: column; gap: 8rpx; }
.form-row { display: flex; align-items: center; gap: 12rpx; min-height: 56rpx; background: #FAFBFC; border-radius: 6rpx; padding: 0 12rpx; }
.form-row.readonly { }

/* 付款明细拆分样式 */
.payment-details-section { flex-direction: column; align-items: stretch; padding: 12rpx; }
.payment-details-header { display: flex; align-items: center; justify-content: space-between; gap: 12rpx; margin-bottom: 8rpx; }
.payment-details-list { flex: 1; }
.payment-detail-item {
  display: flex; align-items: center; gap: 8rpx;
  padding: 8rpx 12rpx; background: #F7F8FA;
  border-radius: 8rpx; margin-bottom: 6rpx;
}
.detail-method-tag {
  padding: 4rpx 14rpx; border-radius: 20rpx;
  font-size: 22rpx; font-weight: 500;
  width: 96rpx; text-align: center;
  background: #E8F0FE; color: #3D6DF7; /* 字典新增方式的默认配色 */
}
.detail-method-tag.tag-cash { background: #FFF7E8; color: #FF7D00; }
.detail-method-tag.tag-card { background: #E8FFEA; color: #00B42A; }
.detail-method-tag.tag-gift { background: #F2F3F5; color: #86909C; }
.detail-amount-input {
  flex: 1; height: 48rpx; padding: 0 16rpx; background: #fff;
  border-radius: 6rpx; font-size: 26rpx; border: 1rpx solid #E5E6EB;
  text-align: right;
}
.detail-delete {
  width: 36rpx; height: 36rpx;
  display: flex; align-items: center; justify-content: center;
  background: #FFF1F0; border-radius: 50%;
}
.add-detail-row {
  display: flex; flex-wrap: wrap; gap: 12rpx; justify-content: flex-end;
}
.add-detail-btn {
  display: flex; align-items: center; gap: 4rpx;
  padding: 6rpx 12rpx; background: #fff;
  border: 1rpx dashed #3D6DF7; border-radius: 20rpx;
}
.add-detail-text { font-size: 22rpx; color: #3D6DF7; }

/* 实付/欠款合并行样式 */
.amount-summary-row { background: #FAFBFC; }
.amount-summary-values {
  flex: 1; display: flex; align-items: center; justify-content: flex-end; gap: 8rpx;
}
.amount-paid { font-size: 28rpx; font-weight: 700; color: #00B42A; }
.amount-divider { color: #C9CDD4; font-size: 24rpx; }
.amount-owed { font-size: 28rpx; font-weight: 700; color: #86909C; }
.amount-owed.has-owed { color: #F53F3F; }

/* 开单时间选择器样式 */
.time-picker-row {
  display: flex; align-items: center; justify-content: space-between;
  padding: 16rpx 24rpx; background: #F7F8FA; border-radius: 8rpx; margin-top: 12rpx;
}
.time-picker-row.time-disabled { opacity: 0.6; }
.time-display { font-size: 28rpx; color: #1D2129; }
.form-label { font-size: 24rpx; color: #86909C; width: 120rpx; min-width: 120rpx; white-space: nowrap; }
.form-input { flex: 1; height: 56rpx; background: #F7F8FA; border-radius: 6rpx; padding: 0 16rpx; font-size: 26rpx; color: #1D2129; text-align: right; box-sizing: border-box; }
.form-value { flex: 1; font-size: 26rpx; color: #1D2129; font-weight: 500; text-align: right; display: flex; align-items: center; justify-content: flex-end; gap: 4rpx; }
.auto-hint { color: #4E5969 !important; font-weight: 400; }

/* 基础信息两列：套餐名称 + 开单时间 合并一行 */
.base-info-row { display: flex; gap: 16rpx; }
.base-info-col { flex: 1; min-width: 0; display: flex; flex-direction: column; }
.base-info-col .time-picker-row { margin-top: 0; padding: 14rpx 16rpx; }
.base-info-col .time-display { font-size: 24rpx; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

/* 归属与备注可折叠卡片 */
.more-section { background: #fff; border-radius: 10rpx; padding: 16rpx 20rpx; margin-bottom: 14rpx; border: 1rpx solid #EDEEF2; }
.more-header { display: flex; align-items: center; gap: 8rpx; }
.more-title-wrap { display: flex; align-items: center; gap: 8rpx; flex-shrink: 0; }
.more-summary { flex: 1; text-align: right; font-size: 22rpx; color: #86909C; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; margin: 0 8rpx; }
.more-body { margin-top: 6rpx; }
.more-row { display: flex; align-items: center; gap: 12rpx; padding: 18rpx 4rpx; border-top: 1rpx solid #F5F6F7; }
.more-label { width: 150rpx; min-width: 150rpx; font-size: 25rpx; color: #1D2129; }
.more-value { flex: 1; text-align: right; font-size: 26rpx; color: #1D2129; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.more-input { flex: 1; height: 56rpx; background: #F7F8FA; border-radius: 6rpx; padding: 0 16rpx; font-size: 26rpx; color: #1D2129; text-align: right; box-sizing: border-box; }
.more-block { padding: 18rpx 4rpx; border-top: 1rpx solid #F5F6F7; }
.more-block .more-label { display: block; width: auto; margin-bottom: 10rpx; }

.payment-section { background: #fff; border-radius: 10rpx; padding: 16rpx 20rpx; margin-bottom: 14rpx; border: 1rpx solid #EDEEF2; }
.item-payment-methods { display: flex; flex-wrap: wrap; gap: 10rpx; flex: 1; }
.submit-bar {
  position: fixed; left: 0; right: 0; bottom: 0; z-index: 50;
  display: flex; align-items: center; gap: 16rpx;
  padding: 16rpx 24rpx calc(16rpx + env(safe-area-inset-bottom));
  background: #fff; box-shadow: 0 -4rpx 16rpx rgba(0, 0, 0, 0.06);
}
.submit-summary { flex: 1; display: flex; align-items: center; gap: 24rpx; overflow: hidden; }
.ss-item { display: flex; flex-direction: column; }
.ss-label { font-size: 20rpx; color: #86909C; line-height: 1.4; }
.ss-value { font-size: 26rpx; font-weight: 700; color: #1D2129; }
.ss-value.paid { color: #00B42A; }
.ss-value.owed { color: #F53F3F; }
.submit-btn-wrap { width: 220rpx; flex-shrink: 0; }

.record-list { display: flex; flex-direction: column; gap: 16rpx; }

.record-card {
  background: #fff;
  border-radius: 16rpx;
  padding: 24rpx;
  box-shadow: 0 2rpx 12rpx rgba(0, 0, 0, 0.04);
}

.rc-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16rpx; }
.rc-header-left { display: flex; align-items: center; gap: 8rpx; }
.rc-no { font-size: 26rpx; font-weight: 600; color: #1D2129; letter-spacing: 0.5rpx; }
.rc-status { font-size: 20rpx; padding: 4rpx 14rpx; border-radius: 20rpx; font-weight: 500;
  &.st-0 { background: #FFF7E8; color: #FF7D00; }
  &.st-1 { background: #E8F0FE; color: #3D6DF7; }
  &.st-2 { background: #E8FFEA; color: #00B42A; }
  &.st-4 { background: #F2F3F5; color: #86909C; }
}

.rc-items { display: flex; flex-direction: column; gap: 10rpx; margin-bottom: 4rpx; }
.rc-item-row { display: flex; align-items: center; gap: 12rpx; padding: 10rpx 16rpx; background: #FAFBFC; border-radius: 10rpx; }
.rc-item-name { flex: 1; font-size: 25rpx; color: #1D2129; font-weight: 500; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.rc-item-qty { font-size: 23rpx; color: #86909C; flex-shrink: 0; }
.rc-item-price { font-size: 25rpx; color: #1D2129; font-weight: 600; flex-shrink: 0; }

.rc-divider { height: 1rpx; background: linear-gradient(90deg, transparent, #E5E6EB, transparent); margin: 16rpx 0; }

.rc-amounts { display: flex; align-items: center; gap: 24rpx; padding: 16rpx 20rpx; background: linear-gradient(135deg, #F7F8FA, #FDFEFF); border-radius: 12rpx; margin-bottom: 12rpx; }
.rc-amount-group { display: flex; align-items: baseline; gap: 6rpx; }
.rc-amt-label { font-size: 21rpx; color: #86909C; }
.rc-amt-deal { font-size: 28rpx; font-weight: 700; color: #FF6B35; }
.rc-amt-paid { font-size: 28rpx; font-weight: 700; color: #00B42A; }
.rc-amt-owed { font-size: 26rpx; font-weight: 700; color: #F53F3F; }
.rc-amt-method { font-size: 24rpx; font-weight: 500; color: #3D6DF7; background: #E8F0FE; padding: 2rpx 12rpx; border-radius: 6rpx; }

.rc-footer { display: flex; justify-content: space-between; align-items: center; }
.rc-meta-row { display: flex; align-items: center; gap: 8rpx; }
.rc-meta-item { display: flex; align-items: center; gap: 4rpx; white-space: nowrap; flex-shrink: 0; }
.rc-meta-val { font-size: 22rpx; color: #86909C; white-space: nowrap; }
.rc-meta-sep { font-size: 18rpx; color: #E5E6EB; margin: 0 4rpx; }
.rc-time { font-size: 21rpx; color: #C9CDD4; }

.rc-remark { display: flex; align-items: flex-start; gap: 6rpx; margin-top: 12rpx; padding-top: 12rpx; border-top: 1rpx dashed #EDEEF2; }
.rc-remark-text { font-size: 23rpx; color: #86909C; line-height: 1.5; }
.record-type { font-size: 24rpx; color: #3D6DF7; font-weight: 500; }
.record-content { font-size: 25rpx; color: #4E5969; }

.rc-owed-card { border-left: 6rpx solid #F53F3F; }
.rc-owed-badge { font-size: 24rpx; font-weight: 700; color: #F53F3F; background: #FEF2F2; padding: 4rpx 16rpx; border-radius: 20rpx; }
.rc-owed-info { gap: 4rpx; }
.rc-action-row { display: flex; justify-content: flex-end; padding: 8rpx 0; }
.rc-repay-btn { display: flex; align-items: center; gap: 8rpx; padding: 14rpx 40rpx; background: linear-gradient(135deg, #F53F3F 0%, #FF7875 100%); border-radius: 30rpx;
  .rc-repay-text { font-size: 26rpx; color: #fff; font-weight: 600; }
}

.repay-popup { background: #fff; border-radius: 20rpx 20rpx 0 0; max-height: 80vh; }
/* 还款/还款详情弹窗：内容滚动交给内部 scroll-view（u-popup 内容层 catchtouchmove 会拦截普通 overflow 滚动） */
.repay-popup .popup-body { max-height: none; overflow: visible; }
.popup-scroll { max-height: 58vh; }
.popup-header { display: flex; justify-content: space-between; align-items: center; padding: 28rpx; border-bottom: 1rpx solid #F2F3F5; }
.popup-title { font-size: 30rpx; font-weight: 600; color: #1D2129; }
.popup-close { padding: 8rpx; }
.popup-body { padding: 20rpx 28rpx; max-height: 50vh; overflow-y: auto; }
.repay-info-row { margin-bottom: 18rpx; }
.repay-label { font-size: 26rpx; color: #86909C; margin-bottom: 8rpx; display: block; }
.repay-value { font-size: 28rpx; color: #1D2129; font-weight: 500;
  &.owed { color: #F53F3F; }
}
.repay-input-wrap { display: flex; align-items: center; background: #F7F8FA; border-radius: 10rpx; padding: 0 20rpx; height: 80rpx; box-sizing: border-box; }
.repay-picker-row { display: flex; align-items: center; justify-content: space-between; background: #F7F8FA; border-radius: 10rpx; padding: 16rpx 20rpx; }
.currency { font-size: 30rpx; color: #1D2129; font-weight: 600; margin-right: 6rpx; }
.repay-input { flex: 1; font-size: 30rpx; color: #1D2129; height: 80rpx; }
.payment-methods { display: flex; flex-wrap: wrap; gap: 12rpx; }
.method-tag { padding: 14rpx 28rpx; background: #F7F8FA; border-radius: 8rpx; border: 1rpx solid transparent;
  text { font-size: 24rpx; color: #4E5969; }
  &.active { background: #EEF2FF; border-color: #3D6DF7;
    text { color: #3D6DF7; }
  }
}
.popup-actions { padding: 20rpx 28rpx calc(20rpx + env(safe-area-inset-bottom)); border-top: 1rpx solid #F2F3F5; }

.card-item-search-popup { background: #fff; border-radius: 20rpx 20rpx 0 0; max-height: 80vh; }
.card-item-search-popup .popup-header { display: flex; justify-content: space-between; align-items: center; padding: 28rpx; border-bottom: 1rpx solid #F2F3F5; }
.card-item-search-popup .popup-body { padding: 20rpx 28rpx; max-height: 60vh; overflow-y: auto; }
.search-bar { margin-bottom: 16rpx; }
.card-item-list { display: flex; flex-direction: column; gap: 12rpx; }
/* 部门/员工列表 scroll-view 限高，列表在抽屉内滚动（普通 overflow 滚动会被 u-popup 拦截） */
.list-scroll { max-height: 40vh; }
.card-item-option { display: flex; justify-content: space-between; align-items: center; padding: 20rpx 24rpx; background: #F7F8FA; border-radius: 12rpx; }
/* 未选中圆圈：uview-plus 图标库无 circle 图标，用样式绘制，避免显示英文 */
.radio-empty { width: 20px; height: 20px; border: 2px solid #C9CCD4; border-radius: 50%; box-sizing: border-box; flex-shrink: 0; }
.card-item-info { display: flex; flex-direction: column; gap: 6rpx; flex: 1; }
.card-item-name { font-size: 28rpx; font-weight: 600; color: #1D2129; }
.card-item-meta { font-size: 24rpx; color: #86909C; }

.repay-section { margin-top: 24rpx; }
.repay-section-title { display: flex; align-items: center; gap: 8rpx; margin-bottom: 16rpx; }

.rc-repay-card { border-left: 6rpx solid #3D6DF7; }

.rc-audit-tag { font-size: 20rpx; padding: 4rpx 14rpx; border-radius: 20rpx; font-weight: 500;
  &.audit-pending { background: #FFF7E8; color: #FF7D00; }
  &.audit-pass { background: #E8FFEA; color: #00B42A; }
  &.audit-reject { background: #FEF2F2; color: #F53F3F; }
  &.audit-cancel { background: #F2F3F5; color: #86909C; }
}

.rc-repay-info { display: flex; flex-direction: column; gap: 8rpx; padding: 8rpx 0; }
.rc-repay-row { display: flex; align-items: center; gap: 12rpx; }
.rc-repay-label { font-size: 24rpx; color: #86909C; width: 80rpx; min-width: 80rpx; }
.rc-repay-value { font-size: 25rpx; color: #1D2129; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }

.rc-repay-footer { display: flex; justify-content: space-between; align-items: center; }
.rc-repay-actions { display: flex; align-items: center; gap: 12rpx; }
.rc-action-btn { display: flex; align-items: center; gap: 4rpx; padding: 8rpx 18rpx; border-radius: 20rpx; font-size: 22rpx; font-weight: 500; }
.rc-btn-pass { background: #00B42A; color: #fff; }
.rc-btn-reject { background: #F53F3F; color: #fff; }
.rc-btn-cancel { background: #F2F3F5; color: #86909C; }

.reject-popup { background: #fff; border-radius: 20rpx; width: 600rpx; }
.detail-action-row { display: flex; gap: 16rpx; }
.detail-action-row :deep(.u-button) { flex: 1; }
</style>
