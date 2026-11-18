<template>
    <el-dialog v-model="dialogVisible" :width="600" :close-on-click-modal="false" :before-close="close">
        <template #title="">
            <div class="flex flex-col">
                <span>渠道国家配置</span>
                <span class="text-sm text-gray-500">（针对渠道过滤国家数据，如：US表示不拿美国的号码）</span>
            </div>
        </template>
        <el-form ref="formRef" :model="formData" >
            <el-form-item label="选择国家" prop="country">
                <el-select v-model="formData.country" class="m-2" placeholder="请选择国家" filterable multiple>
                    <el-option v-for="item in countryList" :key="item.id" :label="item.name" :value="item.id" />
                </el-select>
            </el-form-item>
        </el-form>
        <template #footer>
            <span class="dialog-footer">
                <el-button @click="close">取消</el-button>
                <el-button type="primary" @click="handleSubmit">确定</el-button>
            </span>
        </template>
    </el-dialog>
</template>
<script setup lang="ts">
import { getCountryListApi } from "@/api/acl/user";
import { setCountryApi } from "@/api/system/channel";
import { ElMessage, FormInstance } from "element-plus";
import { cloneDeep } from "lodash";
import { onMounted, reactive, ref } from 'vue';
const dialogVisible = ref(false);
const countryList = ref([]);
const formRef = ref<FormInstance>();
const emits = defineEmits(["success"]);
const initFormData = {
    country: []
}
const formData = reactive<any>(cloneDeep(initFormData))
const rules = reactive({
    country: [{ required: true, message: "请选择国家", trigger: "blur" }]
})
async function handleSubmit() {
    await formRef.value.validate();
    setCountryApi({
        channel_id: JSON.stringify(formData.id),
        country: formData.country.join(",")
    }).then(res => {
        console.log('res::', res);
        ElMessage.success("配置成功");
        emits("success");
        close();
    })
    console.log("确定")
}
function open(row) {
    console.log('row::', row)
    const chns = row.chn?.split(',').filter(item => item);
    Object.assign(formData, cloneDeep(initFormData));
    Object.assign(formData, {
        ...row,
        country: chns.length ? chns : []
    })
    console.log('formData::', formData)
    dialogVisible.value = true;
}
function close() {
    dialogVisible.value = false;
}
onMounted(() => {
    getCountryListApi({ is_used: 1 }).then(res => {
        countryList.value = res.data;
    })
})
defineExpose({
    open,
    close
})
</script>
<style scoped>
:deep(.el-form-item) {
    align-items: center;
}
</style>