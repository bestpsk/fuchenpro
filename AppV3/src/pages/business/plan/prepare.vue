<template>
  <PlanStockOutForm v-if="ready" :plan-id="planId" @success="onSuccess" />
</template>

<script setup>
/**
 * 方案出货页面（薄壳）
 * 复用 PlanStockOutForm 组件：从方案分批直出，生成出货单挂方案明细
 */
import { ref, onMounted } from 'vue'
import PlanStockOutForm from '@/components/business/PlanStockOutForm.vue'

const planId = ref(null)
const ready = ref(false)

function onSuccess() {
  const pages = getCurrentPages()
  if (pages.length > 1) {
    uni.navigateBack()
  } else {
    uni.redirectTo({ url: '/pages/business/plan/index' })
  }
}

onMounted(() => {
  const pages = getCurrentPages()
  const options = pages[pages.length - 1].options || {}
  planId.value = options.planId ? parseInt(options.planId) : null
  ready.value = true
})
</script>

<style lang="scss">
page { background-color: #F5F7FA; }
</style>
