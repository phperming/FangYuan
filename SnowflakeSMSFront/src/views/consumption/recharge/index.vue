<template>
    <div>
        <el-card ref="rechargeRef" v-permission="35">
            <el-row>
                <el-form v-model="formData">
                    <el-row>
                        <el-form-item label="用户名称">
                            <el-input placeholder="请输入用户名称" v-model="formData.username"></el-input>
                        </el-form-item>
                        <el-form-item label="订单名称">
                            <el-input placeholder="请输入订单名称" v-model="formData.order_name"></el-input>
                        </el-form-item>
                        <el-form-item label="创建时间">
                            <el-date-picker style="width:240px" v-model="timeList" type="daterange" start-placeholder="开始日期"
                                end-placeholder="结束日期" @change="getStampDate" />
                        </el-form-item>
                    </el-row>
                </el-form>
                <div class="consumption__btn">
                    <el-button type="primary" @click="getRechargeList">查询</el-button>
                    <el-button @click="rechargeListExport" v-permission="36">导出</el-button>
                </div>
            </el-row>
            <el-table class="parameter__table" ref="multipleTableRef" :data="consumptionList" style="width: 100%"
                :row-style="{ height: '80px' }" @selection-change="handleSelectionChange" v-loading="isLoading">
                <el-table-column type="selection" width="55" />
                <el-table-column type="index" label="序号" width="80" align="center">
                </el-table-column>
                <el-table-column property="user_id" label="用户ID" />
                <el-table-column property="username" label="用户名" show-overflow-tooltip />
                <el-table-column property="type" label="类型">
                    <template v-slot="{ row }">
                        <el-tag size="large" v-if="row.type === 1" class="ml-2" type="success">充值</el-tag>
                        <el-tag size="large" v-if="row.type === 2" class="ml-2" type="info">退还</el-tag>
                        <el-tag size="large" v-if="row.type === 3" class="ml-2" type="danger">支出</el-tag>
                    </template>
                </el-table-column>
                <el-table-column property="money" label="充值金额(usdt)" />
                <el-table-column property="integral" label="积分明细">
                </el-table-column>
                <el-table-column property="before_integral" label="消费前积分" />
                <el-table-column property="after_integral" label="消费后积分" />
                <el-table-column property="remark" label="充值备注" />
                <el-table-column property="create_time" label="创建时间" width="160" />
            </el-table>
            <el-pagination v-model:current-page="currentPage" v-model:page-size="pageSize" :page-sizes="[10, 20, 50, 100]"
                layout="prev, pager, next, jumper,->,total, sizes" :total="total" @size-change="getRechargeList"
                @current-change="getRechargeList" />
        </el-card>
    </div>
</template>

<script lang="ts">
export default {
    name: 'XRecharge'
}
</script>

<script lang="ts" setup>
import { ref, reactive, onMounted } from "vue"
import { rechargeListExportApi, getRechargeListApi } from "@/api/consumption/recharge"
import { ElMessage } from 'element-plus';

const rechargeRef = ref()

//导出充值记录
const rechargeListExport = async () => {
    if (consumptionList.value.length === 0) {
        ElMessage({
            type: "error",
            message: "请先获取需要导出的充值记录列表"
        })
        return
    }
    await rechargeListExportApi({
        username: formData.username,
        order_name: formData.order_name,
        begin_time: formData.begin_time,
        end_time: formData.end_time
    })
}

//条件查询
const formData = reactive({
    username: "",
    order_name: "",
    begin_time: 0,
    end_time: 0
})
const timeList = ref<any>([])
const getTime = () => {
    let starttime = new Date(new Date().setDate(new Date().getDate() - 7))
    let endtime = new Date()
    timeList.value.push(starttime)
    timeList.value.push(endtime)
    getStampDate()
}
// 中国标准时间 转换成 年月日
const getStampDate = () => {
    if (timeList.value === null) {
        formData.begin_time = 0
        formData.end_time = 0
        return
    }
    const date = timeList
    const stampList = date.value.map(item => item.getTime())
    formData.begin_time = Math.floor(stampList[0] / 1000)
    formData.end_time = Math.floor((stampList[1]) / 1000 + 86400)
}
//多选事件
const handleSelectionChange = () => {

}
onMounted(getTime)

//分页展示消费数据
const currentPage = ref(1)
const pageSize = ref(10)
const total = ref(0)
const consumptionList = ref<any>([])
const isLoading = ref(false)
const getRechargeList = async () => {
    isLoading.value = true
    try {
        const res = await getRechargeListApi({ ...formData, page: currentPage.value, size: pageSize.value })
        consumptionList.value = res.data.data
        total.value = res.data.total
    } catch (error) { }
    isLoading.value = false
}
onMounted(getRechargeList)
</script>

<style scoped>
.consumption__btn {
    margin-left: 20px;
}

.el-form-item {
    margin-left: 10px;
}

.el-table {
    margin: 20px 0;
}
</style>