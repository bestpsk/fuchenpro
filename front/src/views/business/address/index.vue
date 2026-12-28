<template>
  <div class="app-container">
    <el-form :model="queryParams" ref="queryRef" :inline="true" v-show="showSearch" label-width="68px">
      <el-form-item label="企业名称" prop="enterpriseId">
        <el-select v-model="queryParams.enterpriseId" placeholder="请选择企业" clearable filterable remote :remote-method="searchEnterpriseOptions" :loading="enterpriseLoading" style="width: 200px">
          <el-option v-for="item in enterpriseOptions" :key="item.enterpriseId" :label="item.enterpriseName" :value="item.enterpriseId" />
        </el-select>
      </el-form-item>
      <el-form-item label="关键字" prop="keyword">
        <el-input v-model="queryParams.keyword" placeholder="收货人/电话/地址" clearable style="width: 200px" @keyup.enter="handleQuery" />
      </el-form-item>
      <el-form-item label="状态" prop="status">
        <el-select v-model="queryParams.status" placeholder="全部" clearable style="width: 120px">
          <el-option label="正常" value="0" />
          <el-option label="停用" value="1" />
        </el-select>
      </el-form-item>
      <el-form-item>
        <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
        <el-button icon="Refresh" @click="resetQuery">重置</el-button>
      </el-form-item>
    </el-form>

    <el-row :gutter="10" class="mb8" style="margin-bottom: 15px">
      <el-col :span="1.5">
        <el-button type="primary" plain icon="Plus" @click="handleAdd" v-hasPermi="['business:address:add']">新增</el-button>
      </el-col>
      <right-toolbar v-model:showSearch="showSearch" @queryTable="getList"></right-toolbar>
    </el-row>

    <el-table v-loading="loading" :data="addressList">
      <el-table-column label="企业名称" prop="enterpriseName" min-width="140" show-overflow-tooltip />
      <el-table-column label="收货人" prop="receiverName" min-width="100" />
      <el-table-column label="联系电话" prop="receiverPhone" min-width="120" />
      <el-table-column label="收货地址" prop="receiverAddress" min-width="220" show-overflow-tooltip />
      <el-table-column label="默认" align="center" min-width="80">
        <template #default="scope">
          <el-tag v-if="scope.row.isDefault === '1'" type="success" size="small">默认</el-tag>
          <el-button v-else link type="primary" @click="handleSetDefault(scope.row)" v-hasPermi="['business:address:edit']">设默认</el-button>
        </template>
      </el-table-column>
      <el-table-column label="状态" align="center" min-width="80">
        <template #default="scope">
          <el-tag :type="scope.row.status === '0' ? 'success' : 'info'" size="small">{{ scope.row.status === '0' ? '正常' : '停用' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column label="备注" prop="remark" min-width="120" show-overflow-tooltip />
      <el-table-column label="操作" align="center" width="150" fixed="right">
        <template #default="scope">
          <el-button link type="primary" icon="Edit" @click="handleUpdate(scope.row)" v-hasPermi="['business:address:edit']">修改</el-button>
          <el-button link type="danger" icon="Delete" @click="handleDelete(scope.row)" v-hasPermi="['business:address:remove']">删除</el-button>
        </template>
      </el-table-column>
    </el-table>

    <pagination v-show="total > 0" :total="total" v-model:page="queryParams.pageNum" v-model:limit="queryParams.pageSize" @pagination="getList" />

    <el-dialog :title="title" v-model="open" width="600px" append-to-body>
      <el-form ref="addressRef" :model="form" :rules="rules" label-width="90px">
        <el-form-item label="所属企业" prop="enterpriseId">
          <el-select v-model="form.enterpriseId" placeholder="请选择企业" filterable remote :remote-method="searchEnterpriseOptions" :loading="enterpriseLoading" style="width: 100%" :disabled="!!form.addressId">
            <el-option v-for="item in enterpriseOptions" :key="item.enterpriseId" :label="item.enterpriseName" :value="item.enterpriseId" />
          </el-select>
        </el-form-item>
        <el-form-item label="收货人" prop="receiverName">
          <el-input v-model="form.receiverName" placeholder="请输入收货人" style="width: 100%" />
        </el-form-item>
        <el-form-item label="联系电话" prop="receiverPhone">
          <el-input v-model="form.receiverPhone" placeholder="请输入联系电话" style="width: 100%" />
        </el-form-item>
        <el-form-item label="收货地址" prop="receiverAddress">
          <el-input v-model="form.receiverAddress" type="textarea" :rows="2" placeholder="请输入收货地址（含省市区）" maxlength="255" show-word-limit />
        </el-form-item>
        <el-form-item label="设为默认">
          <el-switch v-model="form.isDefault" active-value="1" inactive-value="0" />
        </el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="form.status">
            <el-radio label="0">正常</el-radio>
            <el-radio label="1">停用</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="备注" prop="remark">
          <el-input v-model="form.remark" type="textarea" :rows="2" placeholder="请输入备注" maxlength="500" show-word-limit />
        </el-form-item>
      </el-form>
      <template #footer>
        <div class="dialog-footer">
          <el-button type="primary" @click="submitForm">确 定</el-button>
          <el-button @click="cancel">取 消</el-button>
        </div>
      </template>
    </el-dialog>
  </div>
</template>

<script setup name="BusinessAddress">
import { listAddress, addAddress, updateAddress, delAddress, setAddressDefault } from "@/api/business/address"
import { searchEnterprise } from "@/api/business/enterprise"

const { proxy } = getCurrentInstance()

const addressList = ref([])
const open = ref(false)
const loading = ref(true)
const showSearch = ref(true)
const total = ref(0)
const title = ref("")

const enterpriseOptions = ref([])
const enterpriseLoading = ref(false)

const data = reactive({
  form: {},
  queryParams: {
    pageNum: 1,
    pageSize: 10,
    enterpriseId: undefined,
    keyword: undefined,
    status: undefined
  },
  rules: {
    enterpriseId: [{ required: true, message: "请选择所属企业", trigger: "change" }],
    receiverName: [{ required: true, message: "收货人不能为空", trigger: "blur" }],
    receiverAddress: [{ required: true, message: "收货地址不能为空", trigger: "blur" }]
  }
})

const { queryParams, form, rules } = toRefs(data)

function searchEnterpriseOptions(keyword) {
  enterpriseLoading.value = true
  searchEnterprise(keyword || '').then(response => {
    enterpriseOptions.value = response.data || []
  }).finally(() => {
    enterpriseLoading.value = false
  })
}

function getList() {
  loading.value = true
  listAddress(queryParams.value).then(response => {
    addressList.value = response.rows || []
    total.value = response.total || 0
  }).finally(() => {
    loading.value = false
  })
}

function cancel() {
  open.value = false
  reset()
}

function reset() {
  form.value = {
    addressId: undefined,
    enterpriseId: undefined,
    receiverName: undefined,
    receiverPhone: undefined,
    receiverAddress: undefined,
    isDefault: '0',
    status: '0',
    remark: undefined
  }
  proxy.resetForm("addressRef")
}

function handleQuery() {
  queryParams.value.pageNum = 1
  getList()
}

function resetQuery() {
  proxy.resetForm("queryRef")
  handleQuery()
}

function handleAdd() {
  reset()
  open.value = true
  title.value = "新增收货地址"
}

function handleUpdate(row) {
  reset()
  // 回显所属企业选项
  if (row.enterpriseId && !enterpriseOptions.value.some(e => e.enterpriseId === row.enterpriseId)) {
    enterpriseOptions.value = [...enterpriseOptions.value, { enterpriseId: row.enterpriseId, enterpriseName: row.enterpriseName }]
  }
  form.value = {
    addressId: row.addressId,
    enterpriseId: row.enterpriseId,
    receiverName: row.receiverName,
    receiverPhone: row.receiverPhone,
    receiverAddress: row.receiverAddress,
    isDefault: row.isDefault || '0',
    status: row.status || '0',
    remark: row.remark
  }
  open.value = true
  title.value = "修改收货地址"
}

function submitForm() {
  proxy.$refs["addressRef"].validate(valid => {
    if (valid) {
      if (form.value.addressId != undefined) {
        updateAddress(form.value).then(() => {
          proxy.$modal.msgSuccess("修改成功")
          open.value = false
          getList()
        })
      } else {
        addAddress(form.value).then(() => {
          proxy.$modal.msgSuccess("新增成功")
          open.value = false
          getList()
        })
      }
    }
  })
}

function handleDelete(row) {
  proxy.$modal.confirm('确认删除收货地址"' + (row.receiverName || '') + ' ' + (row.receiverAddress || '') + '"？').then(() => {
    return delAddress(row.addressId)
  }).then(() => {
    proxy.$modal.msgSuccess("删除成功")
    getList()
  }).catch(() => {})
}

function handleSetDefault(row) {
  proxy.$modal.confirm('确认将该地址设为默认收货地址？').then(() => {
    return setAddressDefault(row.addressId)
  }).then(() => {
    proxy.$modal.msgSuccess("已设为默认")
    getList()
  }).catch(() => {})
}

searchEnterpriseOptions('')
getList()
</script>
