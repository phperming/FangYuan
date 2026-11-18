<template>
    <div class="size-full flex flex-col gap-y-6" id="container">
        <el-card>
            <div class="!flex gap-x-6 overflow-x-auto">
                <div class="flex-1 !h-fit">
                    <el-form class="flex gap-x-2">
                        <el-form-item>
                            <el-select v-model="requestNum.source_type">
                                <el-option v-for="item in sourceTypes" :key="item.source_type" :label="item.name"
                                    :value="item.source_type" />
                            </el-select>
                        </el-form-item>
                        <el-form-item>
                            <el-select v-model="requestNum.product_id">
                                <el-option v-for="item in productList" :key="item.product_id" :label="`${item.product_id}-${item.name}`"
                                    :value="item.product_id" />
                            </el-select>
                        </el-form-item>
                        <el-form-item>
                            <el-date-picker :disabledDate="disabledDate" v-model="requestNum.day" type="date"
                                placeholder="选择时间" />
                        </el-form-item>
                    </el-form>
                    <div class="h-[400px] w-full" id="orderStatRequestNumChart"></div>
                </div>
                <div class="flex-1 !h-fit">
                    <el-form class="flex gap-x-2">
                        <el-form-item>
                            <el-select v-model="orderStatHour.source_type">
                                <el-option v-for="item in sourceTypes" :key="item.source_type" :label="item.name"
                                    :value="item.source_type" />
                            </el-select>
                        </el-form-item>
                        <el-form-item>
                            <el-select v-model="orderStatHour.product_id">
                                <el-option v-for="item in productList" :key="item.product_id" :label="`${item.product_id}-${item.name}`"
                                    :value="item.product_id" />
                            </el-select>
                        </el-form-item>
                        <el-form-item>
                            <el-date-picker :disabledDate="disabledDate" v-model="orderStatHour.day" type="date"
                                placeholder="选择时间" />
                        </el-form-item>
                    </el-form>
                    <div class="h-[400px] w-full" id="orderStatHourChart"></div>
                </div>
            </div>
        </el-card>
        <el-card class="w-full">
            <el-form class="flex gap-x-6 flex-wrap">
                <el-form-item label="产品名称">
                    <el-select clearable v-model="otherParms.product_id">
                        <el-option v-for="item in productList" :key="item.product_id" :label="`${item.product_id}-${item.name}`"
                            :value="item.product_id" />
                    </el-select>
                </el-form-item>
                <el-form-item label="资源方">
                    <el-select clearable v-model="otherParms.source_type">
                        <el-option v-for="item in sourceTypes" :key="item.source_type" :label="item.name"
                            :value="item.source_type" />
                    </el-select>
                </el-form-item>
                <el-form-item label="渠道名称">
                    <el-select clearable v-model="otherParms.channel_id">
                        <el-option v-for="item in channelList" :key="item.id" :label="item.name" :value="item.id" />
                    </el-select>
                </el-form-item>
                <el-form-item label="时间范围">
                    <el-date-picker v-model="otherParms.times" :disabledDate="disabledDate" type="daterange"
                        range-separator="至" start-placeholder="开始时间" end-placeholder="结束时间" />
                </el-form-item>
                <el-form-item>
                    <el-button type="primary" @click="handleSubmit">查询</el-button>
                    <el-button @click="handleReset">重置</el-button>
                    <el-button :loading="loading" @click="handleExport">导出</el-button>
                </el-form-item>
            </el-form>
            <Table ref="tableRef" :columns="columns" :api="orderStatSourceTypeApi" :params="params"
                :row-style="{ height: '80px' }">
            </Table>
        </el-card>
    </div>
</template>
<script lang="ts" setup>
import { orderStatRequestNumChartApi, orderStatHourChartApi, orderStatSourceTypeApi, orderStatSourceTypeExportApi } from "@/api/order/channelStatList";
import {
    getAllSourceTypeApi,
    getChannelListApi
} from "@/api/system/channel";
import { getProductsListApi } from "@/api/acl/user";
import { onBeforeMount, onMounted, reactive, ref, watch } from "vue";
import { Table } from "@/components/Table";
import * as echarts from 'echarts';
import { ElLoading } from "element-plus";
import { clone } from "lodash";
const sourceTypes = ref([]);
const productList = ref([]);
const channelList = ref([]);
const loading = ref(false);
const tableRef = ref();
const columns = ref([{
    label: "日期",
    key: "period",
}, {
    label: "资源方",
    key: "sourcename"
}, {
    label: "产品名称",
    key: "productname",
}, {
    label: "渠道名称",
    key: "channelname"
}, {
    label: "请求数",
    key: "request_num"
}, {
    label: "响应请求数",
    key: "request_ok_num"
}, {
    label: "响应请求率",
    key: "request_ok_ratio"
}, {
    label: "生成订单数",
    key: "order_num"
}, {
    label: "成功订单数",
    key: "success_num"
}, {
    label: "获码成功率",
    key: "success_ratio"
}, {
    label: "请求成功率",
    key: "request_ratio"
}, {
    label: "消费积分",
    key: "total_integral"
}]);
const params = reactive({
    page: 1,
    size: 10,
});
const initParams = reactive({
    source_type: 1,
    product_id: 2,
    channel_id: "",
    begin_time: 0,
    end_time: 0,
    times: [] as any
})
const otherParms = reactive(clone(initParams))
const requestNum: any = reactive({
    source_type: 1,
    product_id: 2,
    begin_time: "",
    end_time: "",
    times: [] as any
});
const orderStatHour = reactive({
    source_type: 1,
    product_id: 2,
    day: ""
});
watch(() => requestNum, () => {
    hanldeOrderStatRequestNumChart();
}, {
    deep: true
})
watch(() => orderStatHour, () => {
    hanldeOrderStatHourChart();
}, {
    deep: true
})
const orderStatHourOption = reactive({
    title: {
        text: '生成订单数分析'
    },
    tooltip: {
        trigger: 'axis'
    },
    legend: {
        data: ['Email', 'Union Ads', 'Video Ads', 'Direct', 'Search Engine']
    },
    grid: {
        left: '3%',
        right: '4%',
        bottom: '3%',
        containLabel: true
    },
    xAxis: {
        type: 'category',
        boundaryGap: false,
        data: []
    },
    yAxis: {
        type: 'value'
    },
    series: []
});
const orderStatRequestNumOption = reactive({
    title: {
        text: '请求响应数分析'
    },
    tooltip: {
        trigger: 'axis'
    },
    legend: {
        data: ['Email', 'Union Ads', 'Video Ads', 'Direct', 'Search Engine']
    },
    xAxis: {
        type: 'category',
        data: []
    },
    grid: {
        left: '3%',
        right: '4%',
        bottom: '3%',
        containLabel: true
    },
    yAxis: {
        type: 'value'
    },
    series: [
        {
            data: [],
            type: 'line'
        }
    ]
})
async function handleExport() {
    loading.value = true;
    Object.assign(params, otherParms);
    const {
        source_type,
        product_id,
        channel_id,
        begin_time,
        end_time,
    } = params as any;
    await orderStatSourceTypeExportApi({
        source_type,
        product_id,
        channel_id,
        begin_time,
        end_time,
    })
    loading.value = false;
}
function handleReset() {
    formatTableForm();
    Object.assign(otherParms, clone(initParams));
    Object.assign(params, otherParms);
    tableRef.value.getList();
}
function handleSubmit() {
    Object.assign(otherParms, {
        ...otherParms,
        begin_time: formatTimestamp(otherParms.times?.[0]),
        end_time: formatTimestamp(otherParms.times?.[1])
    })
    Object.assign(params, otherParms);
    tableRef.value.getList();
    console.log('查询');
}
function disabledDate(time) {
    return time.getTime() > Date.now();
}
function formatDate(date) {
    const year = date.getFullYear();
    const month = (date.getMonth() + 1).toString().padStart(2, '0');
    const day = date.getDate().toString().padStart(2, '0');
    return `${year}-${month}-${day}`;
}
function formatTimestamp(time) {
    const date = new Date(time);
    // 获取时间戳（秒）
    const timestampInSeconds = Math.floor(date.getTime() / 1000);
    return timestampInSeconds;
}
function formatTableForm() {
    const end = new Date();
    const initStart = new Date();
    initStart.setTime(initStart.getTime() - 3600 * 1000 * 24 * 1);
    initParams.times = [formatDate(initStart), formatDate(end)];
    Object.assign(initParams, {
        ...initParams,
        begin_time: formatTimestamp(initParams?.times[0]),
        end_time: formatTimestamp(initParams?.times[1])
    })
    Object.assign(otherParms, initParams);
    console.log('otherParms===', otherParms)
}
function setDefaultDateRange() {
    const start = new Date();
    requestNum.day = formatDate(start);
}
function setDefaultDate() {
    const start = new Date();
    orderStatHour.day = formatDate(start);
}
// 绘制订单
function hanldeOrderStatHourChart() {
    const chartDom = document.getElementById('orderStatHourChart');
    const loading = ElLoading.service({
        lock: true,
        text: 'Loading',
        target: chartDom
    })
    orderStatHourChartApi({
        source_type: orderStatHour.source_type,
        product_id: orderStatHour.product_id,
        day: orderStatHour.day
    }).then(res => {
        orderStatHourOption.xAxis.data = res.data.hourData.map(record => `${record}:00`);
        orderStatHourOption.legend.data = res.data.dayData;
        orderStatHourOption.series = Object.keys(res.data.numData).map((key, index) => {
            const colors = ["#e6a23c", "#67c23a", "#409EFF"];
            return {
                name: res.data.dayData[index],
                type: 'line',
                data: res.data.numData[key],
                itemStyle: {
                    color: colors[index]
                }
            }
        });
        console.log('orderStatHourOption.series;::', orderStatHourOption.series)
        const orderStatHourChart = echarts.init(chartDom);
        orderStatHourChart.setOption(orderStatHourOption);
        requestAnimationFrame(() => loading.close())
    })
}
// 绘制请求响应数
function hanldeOrderStatRequestNumChart() {
    const chartDom = document.getElementById('orderStatRequestNumChart');
    const loading = ElLoading.service({
        lock: true,
        text: 'Loading',
        target: chartDom
    })
    orderStatRequestNumChartApi({
        source_type: requestNum.source_type,
        product_id: requestNum.product_id,
        day: requestNum.day
    }).then(res => {
        orderStatRequestNumOption.xAxis.data = res.data.hourData.map(record => `${record}:00`);
        orderStatRequestNumOption.legend.data = res.data.dayData;
        orderStatRequestNumOption.series = Object.keys(res.data.numData).map((key, index) => {
            const colors = ["#e6a23c", "#67c23a", "#409EFF"];
            return {
                name: res.data.dayData[index],
                type: 'line',
                data: res.data.numData[key],
                itemStyle: {
                    color: colors[index]
                }
            }
        });
        const orderStatRequestNumChart = echarts.init(chartDom);
        orderStatRequestNumChart.setOption(orderStatRequestNumOption);
        requestAnimationFrame(() => loading.close())
    })
}
async function getFormatOptions() {
    const res = await Promise.all([getAllSourceTypeApi(), getProductsListApi(1), getChannelListApi({})]);
    sourceTypes.value = res[0].data;
    productList.value = res[1].data;
    channelList.value = res[2].data.data;
    channelList.value.unshift({
        name: "全部",
        id: 0
    })
    console.log(channelList.value)
    setDefaultDateRange();
    setDefaultDate();
}
onBeforeMount(() => {
    formatTableForm();
    Object.assign(params, otherParms)
})
onMounted(async () => {
    // 获取数据下拉框并格式化
    await getFormatOptions();
})
</script>
<style lang="scss" scoped>
:deep(.el-card) {
    min-height: fit-content  !important;
    max-height: 100%  !important;
}
</style>