<template>
    <div class="flex">
        <el-card class="w-full">
            <el-button :loading="loading" type="primary" style="margin-bottom: 20px"
                @click="handleSync">手动同步</el-button>
            <Table ref="tableRef" :columns="columns" :api="listApi" :params="params" :row-style="{ height: '80px' }">
                <template #file_name_slot="{ row }">
                    <el-button :type="row.file_url ? 'primary' : 'info'" link
                        @click="handleDownload(`${BASE_URL}${row.file_url}`, `${row.file_name}`)">{{ row.file_name
                        }}</el-button>
                </template>
            </Table>
        </el-card>
    </div>
</template>
<script setup lang="ts">
import { onMounted, reactive, ref } from "vue";
import Table from '@/components/Table/Table.vue';
import { listApi, syncApi } from "@/api/system/report";
import { downloadFile } from "@/utils/download";
import { checkAndAppendSuffix } from "@/utils/common";
import { ElMessage } from "element-plus";
const tableRef = ref<tableType>();
const loading = ref(false);
const BASE_URL = import.meta.env.VITE_API_URL;
const columns = ref([{
    label: "文件名",
    key: "file_name",
    slot: "file_name_slot"
}, {
    label: "同步日期",
    key: "day"
}, {
    label: "创建时间",
    key: "create_time"
}]);
const params = reactive({
    page: 1,
    size: 10,
    name: 4,
});
function handleSync() {
    if (loading.value) return;
    loading.value = true;
    syncApi({}).then(_ => {
        ElMessage.success("同步成功")
        tableRef.value?.getList();
    }).finally(() => {
        loading.value = false;
    })
}
function handleDownload(url, name) {
    if (!url) return;
    downloadFile(`${url}`, `${checkAndAppendSuffix(name, '.xlsx')}`)
}
onMounted(() => {
})
</script>
<style lang="scss" scoped></style>