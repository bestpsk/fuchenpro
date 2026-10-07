<template>
   <div class="app-container">
      <el-form :model="queryParams" ref="queryRef" :inline="true" v-show="showSearch">
         <el-form-item label="留言标题" prop="title">
            <el-input v-model="queryParams.title" placeholder="请输入留言标题" clearable style="width: 200px" @keyup.enter="handleQuery" />
         </el-form-item>
         <el-form-item label="发布人" prop="createBy">
            <el-input v-model="queryParams.createBy" placeholder="请输入发布人" clearable style="width: 200px" @keyup.enter="handleQuery" />
         </el-form-item>
         <el-form-item>
            <el-button type="primary" icon="Search" @click="handleQuery">搜索</el-button>
            <el-button icon="Refresh" @click="resetQuery">重置</el-button>
         </el-form-item>
      </el-form>

      <el-row :gutter="10" class="mb8">
         <el-col :span="1.5">
            <el-button type="danger" plain icon="Delete" :disabled="multiple" @click="handleDelete" v-hasPermi="['admin:messageBoard:remove']">删除</el-button>
         </el-col>
         <right-toolbar v-model:showSearch="showSearch" @queryTable="getList" />
      </el-row>

      <el-table v-loading="loading" :data="messageList" @selection-change="handleSelectionChange">
         <el-table-column type="selection" width="55" align="center" />
         <el-table-column label="留言ID" align="center" prop="messageId" min-width="80" />
         <el-table-column label="留言标题" align="center" prop="title" :show-overflow-tooltip="true" />
         <el-table-column label="留言内容" align="center" prop="content" :show-overflow-tooltip="true" />
         <el-table-column label="发布人" align="center" min-width="100">
            <template #default="scope">
               <span>{{ scope.row.createNickName || scope.row.createBy }}</span>
            </template>
         </el-table-column>
         <el-table-column label="回复数" align="center" prop="repliesCount" min-width="80" />
         <el-table-column label="发布时间" align="center" prop="createTime" min-width="160">
            <template #default="scope">
               <span>{{ parseTime(scope.row.createTime) }}</span>
            </template>
         </el-table-column>
         <el-table-column label="操作" align="center" class-name="small-padding fixed-width" width="150">
            <template #default="scope">
               <el-button link type="primary" icon="View" @click="handleDetail(scope.row)">详情</el-button>
               <el-button link type="primary" icon="Delete" @click="handleDelete(scope.row)" v-hasPermi="['admin:messageBoard:remove']">删除</el-button>
            </template>
         </el-table-column>
      </el-table>

      <pagination v-show="total > 0" :total="total" v-model:page="queryParams.pageNum" v-model:limit="queryParams.pageSize" @pagination="getList" />

      <el-dialog title="留言详情" v-model="detailOpen" width="700px" append-to-body>
         <el-descriptions :column="2" border>
            <el-descriptions-item label="留言标题" :span="2">{{ detailForm.title }}</el-descriptions-item>
            <el-descriptions-item label="发布人">{{ detailForm.createNickName || detailForm.createBy }}</el-descriptions-item>
            <el-descriptions-item label="发布时间">{{ parseTime(detailForm.createTime) }}</el-descriptions-item>
            <el-descriptions-item label="留言内容" :span="2">{{ detailForm.content }}</el-descriptions-item>
         </el-descriptions>
         <el-divider content-position="left">回复记录</el-divider>
         <el-timeline v-if="replyList.length > 0">
            <el-timeline-item v-for="reply in replyList" :key="reply.replyId" :timestamp="reply.createTime" placement="top">
               <p style="font-weight: 500; margin-bottom: 4px;">{{ reply.createNickName || reply.createBy }}</p>
               <p>{{ reply.content }}</p>
            </el-timeline-item>
         </el-timeline>
         <el-empty v-else description="暂无回复" :image-size="60" />
      </el-dialog>
   </div>
</template>

<script setup name="MessageBoard">
import { listMessage, getMessage, delMessage } from "@/api/admin/messageBoard"

const { proxy } = getCurrentInstance()

const messageList = ref([])
const loading = ref(true)
const showSearch = ref(true)
const ids = ref([])
const multiple = ref(true)
const total = ref(0)

const detailOpen = ref(false)
const detailForm = ref({})
const replyList = ref([])

const data = reactive({
   queryParams: { pageNum: 1, pageSize: 10, title: undefined, createBy: undefined }
})
const { queryParams } = toRefs(data)

function getList() {
   loading.value = true
   listMessage(queryParams.value).then(response => {
      messageList.value = response.rows
      total.value = response.total
      loading.value = false
   })
}

function handleQuery() {
   queryParams.value.pageNum = 1
   getList()
}

function resetQuery() {
   proxy.resetForm("queryRef")
   handleQuery()
}

function handleSelectionChange(selection) {
   ids.value = selection.map(item => item.messageId)
   multiple.value = !selection.length
}

function handleDetail(row) {
   getMessage(row.messageId).then(response => {
      detailForm.value = response.data
      replyList.value = response.data.replies || []
      detailOpen.value = true
   })
}

function handleDelete(row) {
   const messageIds = row.messageId ? [row.messageId] : ids.value
   proxy.$modal.confirm('是否确认删除留言编号为"' + messageIds + '"的数据项？删除后其下回复将一并删除。').then(() => {
      return delMessage(messageIds)
   }).then(() => {
      getList()
      proxy.$modal.msgSuccess("删除成功")
   }).catch(() => {})
}

getList()
</script>
