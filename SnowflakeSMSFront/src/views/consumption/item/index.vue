<template>
    <el-card ref="recordRef" v-permission="44">
        <el-row>
            <el-form v-model="formData">
                <el-row>
                    <el-form-item label="用户名称">
                        <el-input placeholder="请输入用户名称" v-model="formData.username"></el-input>
                    </el-form-item>
                    <el-form-item label="渠道名称">
                        <el-input placeholder="请输入渠道名称" v-model="formData.channelname"></el-input>
                    </el-form-item>
                    <el-form-item label="产品名称">
                        <el-input placeholder="请输入产品名称" v-model="formData.productname"></el-input>
                    </el-form-item>
                    <el-form-item label="创建时间">
                        <el-date-picker style="width:240px" v-model="timeList" type="daterange" start-placeholder="开始日期"
                            end-placeholder="结束日期" @change="getStampDate" />
                    </el-form-item>
                </el-row>
            </el-form>
            <div class="consumption__btn">
                <el-button type="primary" @click="getConsumptionList">查询</el-button>
                <el-button @click="rechargeListExport" v-permisson="45">导出</el-button>
            </div>
        </el-row>
        <el-table class="parameter__table" ref="multipleTableRef" :data="itemList" style="width: 100%"
            :row-style="{ height: '80px' }" @selection-change="handleSelectionChange" v-loading="isLoading">
            <el-table-column type="selection" width="55" />
            <el-table-column type="index" label="序号" width="80" align="center">
            </el-table-column>
            <el-table-column property="username" label="用户名" show-overflow-tooltip />
            <el-table-column property="user_id" label="用户ID" />
            <el-table-column property="productname" label="产品名称" />
            <el-table-column property="product_id" label="产品ID" />
            <el-table-column property="channelname" label="渠道名称" />
            <el-table-column property="channel_id" label="渠道ID" />
            <el-table-column label="类型">
                <template v-slot="{ row }">
                    <el-tag size="large" v-if="row.type === 1" class="ml-2" type="success">充值</el-tag>
                    <el-tag size="large" v-if="row.type === 2" class="ml-2" type="info">退还</el-tag>
                    <el-tag size="large" v-if="row.type === 3" class="ml-2" type="danger">支出</el-tag>
                </template>
            </el-table-column>
            <el-table-column property="total_integral" label="积分" />
            <el-table-column property="days" label="消费时间" />
        </el-table>
        <el-pagination v-model:current-page="currentPage" v-model:page-size="pageSize" :page-sizes="[10, 20, 50, 100]"
            layout="prev, pager, next, jumper,->,total, sizes" :total="total" @size-change="getConsumptionList" @current-change="getConsumptionList" />
    </el-card>
</template>

<script lang="ts">
export default {
    name: "XRecord"
}
</script>

<script lang="ts" setup>
import { ref, reactive, onMounted } from "vue"
import { getProductListApi, productListExportApi } from "@/api/consumption/item"
import { ElMessage } from "element-plus"

const recordRef = ref()
//导出项目消费
const rechargeListExport = async () => {
    if(itemList.value.length === 0) {
        ElMessage({
            type:"error",
            message:"请先获取需要导出的项目消费列表"
        })
        return
    }
    await productListExportApi({
        username: formData.username,
        channelname: formData.channelname,
        productname: formData.productname,
        begin_time: formData.begin_time,
        end_time: formData.end_time
    })
}

//条件查询
const formData = reactive({
    username: "",
    channelname: "",
    productname: "",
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
const itemList = ref<any>([])
const isLoading = ref(false)
const getConsumptionList = async () => {
    isLoading.value = true
    try {
        const res = await getProductListApi({ ...formData, page: currentPage.value, size: pageSize.value })
        itemList.value = res.data.data
        total.value = res.data.total
    } catch (error) { }
    isLoading.value = false
}

onMounted(getConsumptionList)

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