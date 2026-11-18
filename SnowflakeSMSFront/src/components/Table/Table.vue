<template>
    <el-table ref="tableRef" class="mb-4" :data="dataList" v-loading="loading" v-bind="$attrs"
        :row-style="{ height: '80px' }">
        <el-table-column v-if="!hideCheckbox" type="selection" width="55" />
        <el-table-column v-if="!hideOrder" type="index" label="序号" width="80" align="center">
        </el-table-column>
        <el-table-column v-for="record in tableCol" :key="record.key" :label="record.label" :property="record.key"
            v-bind="record.cssProps">
            <template v-if="record.slot" #default="scope">
                <slot :name="record.slot" :scope="scope" :row="scope.row"></slot>
            </template>
        </el-table-column>
    </el-table>
    <el-pagination v-model:current-page="params.page" v-model:page-size="params.size" :page-sizes="[10, 20, 50, 100]"
        layout="prev, pager, next, jumper,->,total, sizes" @current-change="getList" @size-change="getList"
        :total="total" />
</template>
<script lang="ts">
export default {
    name: 'hwTaskList'
}
</script>

<script lang="ts" setup name="hwTaskList">
import { TableInstance } from "element-plus";
import { ref, onMounted, computed, defineProps, reactive, nextTick } from "vue";
interface Props {
    columns: Array<any>,
    api: (params: {
        [key: string]: any
    }) => Promise<any>,
    params: {
        page: number,
        size: number,
        [key: string]: any
    },
    hideCheckbox?: Boolean,
    hideOrder?: Boolean
}
//分页查询用户列表
const total = ref(0);
const loading = ref(false);
const dataList = ref([]);
const tableExpose = reactive<tableType>({} as any);
const props = defineProps<Props>();
const tableRef = ref<TableInstance>();
const response = reactive({});
const tableCol = computed(() => {
    return props.columns?.filter(item => item.hasOwnProperty('visible') ? Boolean(item.visible) : true)
})
onMounted(() => {
    nextTick(() => {
        tableExpose.element = tableRef.value;
        tableExpose.getList = getList;
        tableExpose.getResponse = getResponse;
    })
    getList();
})
function getResponse() {
    return response;
}
function getList() {
    loading.value = true;
    props.api(props.params).then(res => {
        Object.assign(response, res.data);
        dataList.value = res.data.data;
        total.value = res.data.total;
    }).finally(() => {
        loading.value = false;
    })
}
defineExpose(tableExpose as tableType)
// columns模版
// const columns: any = ref([{
//     label: "主拉手号",
//     key: "main_phone_source",
//     visible: userInfo.is_admin,
//     cssProps: {
//         minWidth: '100px'
//     },
//     slot: "main_phone_source_slot"
// }]);
</script>
<style lang="scss" scoped></style>