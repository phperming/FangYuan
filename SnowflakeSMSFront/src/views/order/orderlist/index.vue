<template>
    <el-card>
        <el-form>
            <el-row>
                <el-form-item label="用户名称">
                    <el-input v-model="formData.username" placeholder="请输入用户名称"></el-input>
                </el-form-item>
                <el-form-item label="渠道名称">
                    <el-input v-model="formData.channelname" placeholder="请输入渠道名称"></el-input>
                </el-form-item>
                <el-form-item label="产品名称">
                    <el-input v-model="formData.productname" placeholder="请输入产品名称"></el-input>
                </el-form-item>
                <el-form-item label="产品ID">
                    <el-input v-model="formData.productid" placeholder="请输入产品ID"></el-input>
                </el-form-item>
                <el-form-item label="状态">
                    <el-select v-model="formData.status" placeholder="请选择状态">
                        <el-option v-for="item in statusOpiton" :key="item.value" :value="item.value"
                            :label="item.label"></el-option>
                    </el-select>
                </el-form-item>
            </el-row>
            <el-row>
                <el-form-item label="创建时间">
                    <el-date-picker style="width:240px" v-model="timeList" type="daterange" start-placeholder="开始日期"
                        end-placeholder="结束日期" @change="getStampDate" />
                </el-form-item>
                <el-button type="primary" :icon="Search" @click="getOrderList" style="margin-left: 20px;">查询</el-button>
                <el-button :icon="Refresh" @click="reset">重置</el-button>
            </el-row>
        </el-form>
        <el-table :data="orderList" :row-style="{ height: '80px' }" v-loading="isLoading">
            <el-table-column type="selection" width="55" />
            <el-table-column type="index" label="序号" width="80" align="center"></el-table-column>
            <el-table-column prop="task_id" label="订单编号" show-overflow-tooltip></el-table-column>
            <el-table-column prop="username" label="客户名称"></el-table-column>
            <el-table-column v-if="userInfoStore.is_admin === 1" prop="channelname" label="渠道" width="80"></el-table-column>
            <el-table-column prop="product_id" label="产品ID" width="80"></el-table-column>
            <el-table-column prop="productname" label="产品名称" show-overflow-tooltip></el-table-column>
            <el-table-column prop="country_code" label="国家编码"></el-table-column>
            <el-table-column prop="phone" label="手机号" width="150"></el-table-column>
            <el-table-column prop="phone_code" label="验证码"></el-table-column>
            <el-table-column prop="integral" label="扣除积分"></el-table-column>
            <el-table-column prop="before_integral" label="扣除前积分"></el-table-column>
            <el-table-column prop="after_integral" label="扣除后积分"></el-table-column>
            <el-table-column prop="status" label="状态">
                <template v-slot="{ row }">
                    <el-tag size="large" v-if="row.status === 0" class="ml-2" type="danger">获取中</el-tag>
                    <el-tag size="large" v-if="row.status === 1" class="ml-2" type="success">已完成</el-tag>
                    <el-tag size="large" v-if="row.status === 2" class="ml-2" type="info">已过期</el-tag>
                    <el-tag size="large" v-if="row.status === 3" class="ml-2" type="info">已取消</el-tag>
                </template>
            </el-table-column>
            <el-table-column prop="create_time" label="创建时间" width="100"></el-table-column>
        </el-table>
        <el-pagination v-model:current-page="currentPage" v-model:page-size="pageSize" :page-sizes="[10, 20, 50, 100]"
            layout="prev, pager, next, jumper,->,total, sizes" :total="total" @size-change="getOrderList"
            @current-change="getOrderList" />
    </el-card>
</template>

<script lang="ts">
export default {
    name: "XStatistics"
}
</script>

<script lang="ts" setup>
import { ref, reactive, onMounted } from "vue"
import { Search, Refresh } from '@element-plus/icons-vue'
import { getOrderListApi } from "@/api/order/orderlist"
import { useUserInfoStore } from "@/stores/userInfo"
import moment from "moment"

const userInfoStore = useUserInfoStore()
//重置
const reset = () => {
    formData.username = "",
    formData.channelname = "",
    formData.productid = "",
    formData.productname = "",
    formData.status = "",
    formData.begin_time = 0,
    formData.end_time = 0
    getOrderList()
}

//条件查询
const formData = reactive({
    username: "",
    channelname: "",
    productid: "",
    productname: "",
    status: "",
    begin_time: 0,
    end_time: 0
})
const timeList = ref<any>([])
const getTime = () => {
    let starttime = new Date(new Date(moment().subtract(1, 'day').format('YYYY-MM-DD')).getTime() + 57600000)
    let endtime = new Date(new Date(moment().subtract(1, 'day').format('YYYY-MM-DD')).getTime() + 57600000)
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
    const stampList = timeList.value
    formData.begin_time = Math.floor(stampList[0] / 1000)
    formData.end_time = Math.floor((stampList[1]) / 1000 + 86399)
}
//多选事件
const handleSelectionChange = () => {

}
onMounted(getTime)
const currentPage = ref(1)
const pageSize = ref(10)
const total = ref(0)
const orderList = ref<any>([])
const isLoading = ref(false)
const statusOpiton = ref([
    {
        value: "",
        label: "全部"
    },
    {
        value: 0,
        label: "获取中"
    },
    {
        value: 1,
        label: "已完成"
    },
    {
        value: 2,
        label: "已过期"
    },
    {
        value: 3,
        label: "已取消"
    },
])
const getOrderList = async () => {
    isLoading.value = true
    try {
        const res = await getOrderListApi({ ...formData, page: currentPage.value, size: pageSize.value })
        orderList.value = res.data.data
        total.value = res.data.total
    } catch (error) { }
    isLoading.value = false
}

onMounted(getOrderList)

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