<template>
    <el-card ref="integralRef" v-permission="54">
        <el-row>
            <el-form v-model="formData">
                <el-row>
                    <el-form-item label="用户名称">
                        <el-input placeholder="请输入用户名称" v-model="formData.username"></el-input>
                    </el-form-item>
                    <el-form-item label="截止时间">
                        <el-date-picker style="width:240px" v-model="timeList" type="daterange" start-placeholder="开始日期"
                            end-placeholder="结束日期" @change="getStampDate" />
                    </el-form-item>
                </el-row>
            </el-form>
            <div class="consumption__btn">
                <el-button type="primary" @click="getIntegralList">查询</el-button>
                <el-button @click="remainIntegralListExport" v-permisson="55">导出</el-button>
            </div>
        </el-row>
        <el-table class="parameter__table" ref="multipleTableRef" :data="channelList" style="width: 100%"
            :row-style="{ height: '80px' }" @selection-change="handleSelectionChange" v-loading="isLoading">
            <el-table-column type="selection" width="55" />
            <el-table-column type="index" label="序号" width="80" align="center">
            </el-table-column>
            <el-table-column property="period" label="日期" />
            <el-table-column property="user_id" label="用户ID" />
            <el-table-column property="username" label="用户名称" />
            <el-table-column property="before_integral" label="前一天剩余积分">
            </el-table-column>
            <el-table-column property="total_integral" label="当天消费积分">
            </el-table-column>
            <el-table-column property="after_integral" label="当天剩余积分">
            </el-table-column>
        </el-table>
        <el-pagination v-model:current-page="currentPage" v-model:page-size="pageSize" :page-sizes="[10, 20, 50, 100]"
            layout="prev, pager, next, jumper,->,total, sizes" :total="total" @size-change="getIntegralList"
            @current-change="getIntegralList" />
    </el-card>
</template>

<script lang="ts">
export default {
    name: "XChannel"
}
</script>

<script lang="ts" setup>
import { ref, reactive, onMounted } from "vue"
import { getRemainIntegralListApi, remainIntegralListExportApi } from "@/api/consumption/integral"
import { ElMessage } from "element-plus"
import moment from "moment"

const integralRef = ref()
const timeList = ref<any>([])
//条件查询
const formData = reactive({
    username: "",
    begin_time: 0,
    end_time: 0
})
const timeValue = ref()
const getTime = () => {
    let starttime = new Date(new Date(moment().subtract(1, 'day').format('YYYY-MM-DD')).getTime()-28800000)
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
const multipleSelection = ref([])
const handleSelectionChange = (val) => {
    multipleSelection.value = val.map(item => item.channelname)
}
onMounted(getTime)

//分页展示消费数据
const currentPage = ref(1)
const pageSize = ref(10)
const total = ref(0)
const channelList = ref<any>([])
const isLoading = ref(false)
const getIntegralList = async () => {
    isLoading.value = true
    try {
        const res = await getRemainIntegralListApi({ ...formData, page: currentPage.value, size: pageSize.value })
        channelList.value = res.data.data
        total.value = res.data.total
    } catch (error) { }
    isLoading.value = false
}

onMounted(getIntegralList)

//导出渠道消费
const remainIntegralListExport = async () => {
    if (channelList.value.length === 0) {
        ElMessage({
            type: "error",
            message: "请先获取需要导出的渠道消费列表"
        })
        return
    }
    try {
        await remainIntegralListExportApi({
            username: formData.username,
            begin_time: formData.begin_time,
            end_time: formData.end_time,
            page: currentPage.value,
            size: pageSize.value
        })
    } catch (error) { }
}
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