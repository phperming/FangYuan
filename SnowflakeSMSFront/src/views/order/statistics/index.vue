<template>
    <el-card v-permission="50">
        <el-form>
            <el-row>
                <el-form-item label="用户名称">
                    <el-input v-model="formData.username" placeholder="请输入用户名称"></el-input>
                </el-form-item>
                <el-form-item label="产品名称">
                    <el-input v-model="formData.productname" placeholder="请输入产品名称"></el-input>
                </el-form-item>
                <el-form-item label="渠道名称">
                    <el-input v-model="formData.channelname" placeholder="请输入渠道名称"></el-input>
                </el-form-item>
                <el-form-item label="创建时间">
                    <el-date-picker style="width:240px" v-model="timeList" type="daterange" start-placeholder="开始日期"
                        end-placeholder="结束日期" @change="getStampDate" />
                </el-form-item>
                <el-button type="primary" :icon="Search" @click="getOrderStatList" style="margin-left: 20px;">查询</el-button>
                <el-button @click="orderStatListExport" v-permission="51">导出</el-button>
            </el-row>
        </el-form>
        <el-table :data="statisticList" v-loading="isLoading">
            <el-table-column type="selection" width="55" />
            <el-table-column type="index" label="序号" width="80" align="center"></el-table-column>
            <el-table-column prop="period" label="日期"></el-table-column>
            <el-table-column prop="user_id" label="客户ID"></el-table-column>
            <el-table-column prop="username" label="客户名称"></el-table-column>
            <el-table-column prop="product_id" label="产品ID"></el-table-column>
            <el-table-column prop="request_num" label="请求数"></el-table-column>
            <el-table-column prop="request_ok_num" label="响应请求数"></el-table-column>
            <el-table-column prop="request_ok_ratio" label="响应请求率"></el-table-column>
            <el-table-column prop="productname" label="产品名称"></el-table-column>
            <el-table-column prop="channelname" label="渠道名称"></el-table-column>
            <el-table-column prop="order_num" label="生成订单数"></el-table-column>
            <el-table-column prop="success_num" label="成功订单数"></el-table-column>
            <el-table-column prop="fail_num" label="未成功订单数"></el-table-column>
            <el-table-column prop="success_ratio" label="获码成功率"></el-table-column>
            <el-table-column prop="request_ratio" label="请求成功率"></el-table-column>
            <el-table-column prop="total_integral" label="消费积分">
            </el-table-column>
        </el-table>
        <el-pagination v-model:current-page="currentPage" v-model:page-size="pageSize" :page-sizes="[10, 20, 50, 100]"
            layout="prev, pager, next, jumper,->,total, sizes" :total="total" @size-change="getOrderStatList"
            @current-change="getOrderStatList" />
    </el-card>
</template>

<script lang="ts">
export default {
    name: "XStatistics"
}
</script>

<script lang="ts" setup>
import { ref, reactive, onMounted } from "vue"
import { Search } from '@element-plus/icons-vue'
import { getOrderStatListApi, orderStatListExportApi } from "@/api/order/statistic"
import { ElMessage } from "element-plus"
//导出消费记录
const orderStatListExport = async () => {
    if (statisticList.value.length === 0) {
        ElMessage({
            type: "error",
            message: "请先获取需要导出的消费记录列表"
        })
        return
    }
    await orderStatListExportApi({
        username: formData.username,
        productname: formData.productname,
        channelname: formData.channelname,
        begin_time: formData.begin_time,
        end_time: formData.end_time
    })
}

//条件查询
const formData = reactive({
    username: "",
    productname: "",
    channelname: "",
    begin_time: 0,
    end_time: 0
})
const timeList = ref<any>([])
const getTime = () => {
    let starttime = new Date(new Date().setDate(new Date().getDate() - 1))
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
const statisticList = ref<any>([])
const isLoading = ref(false)
const getOrderStatList = async () => {
    isLoading.value = true
    try {
        const res = await getOrderStatListApi({ ...formData, page: currentPage.value, size: pageSize.value })
        statisticList.value = res.data.data
        total.value = res.data.total
    } catch (error) { }
    isLoading.value = false
}

onMounted(getOrderStatList)

</script>

<style lang="scss" scoped>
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