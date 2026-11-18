<template>
    <el-dialog v-model="addItemDialogVisible" title="添加国家" width="900" :close-on-click-modal="false"
        :before-close="close">
        <el-form>
            <el-form-item>
                <el-button @click="addItem" type="primary" style="margin-left: 20px">
                    <el-icon>
                        <Plus />
                    </el-icon>
                    添加国家
                </el-button>
            </el-form-item>
            <el-form-item>
                <el-table :data="itemList">
                    <el-table-column type="index" label="序号" align="center" width="60" />
                    <el-table-column>
                        <template #default="{ row, $index }">
                            <el-row>
                                <el-form ref="addItemRef" :model="itemList" :rules="addItemRules">
                                    <el-row>
                                        <el-form-item>
                                            <el-select v-model="itemList[$index].country" class="m-2"
                                                placeholder="请选择国家" filterable>
                                                <el-option v-for="item in countryList" :key="item.id" :label="item.name"
                                                    :value="item.id" />
                                            </el-select>
                                        </el-form-item>
                                        <el-row>
                                            <el-form-item>
                                                <el-input v-model="itemList[$index].price" placeholder="请输入价格"
                                                    style="width: 214px; margin-left: 20px" type="number"></el-input>
                                            </el-form-item>
                                        </el-row>
                                        <el-form-item>
                                            <el-button type="danger" :icon="Delete" style="margin-left: 20px"
                                                @click="removeItem($index)"></el-button>
                                        </el-form-item>
                                    </el-row>
                                </el-form>
                            </el-row>
                        </template>
                    </el-table-column>
                </el-table>
            </el-form-item>
        </el-form>
        <template #footer>
            <span class="dialog-footer">
                <el-button @click="close">取消</el-button>
                <el-button type="primary" @click="submitAddItem"> 确定 </el-button>
            </span>
        </template>
    </el-dialog>
</template>
<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue';
import { Delete, Plus } from "@element-plus/icons-vue";
import { getCountryListApi } from "@/api/acl/user";
import { setCountryPriceApi } from '@/api/system/channel';
import { ElMessage } from 'element-plus';
import { emit } from 'process';
const itemObj = reactive<any>({});
const itemList = ref<any>([]);
const countryList = ref([]);
const addItemDialogVisible = ref(false);
const addItemRules = reactive({

})
const emits = defineEmits(["success"])
onMounted(() => {
    getCountryListApi({ is_used: 1 }).then(res => {
        countryList.value = res.data;
    })
})
const removeItem = (index) => {
    itemList.value.splice(index, 1);
};
const addItem = () => {
    const item = itemList.value[itemList.value.length - 1];
    if (itemList.value.length && Object.keys(item).some(key => !item[key])) {
        return;
    }
    itemList.value.push({
        country: "",
        price: "",
    });
}
const submitAddItem = () => {
    const item = itemList.value[itemList.value.length - 1];
    if (!itemList.value.length || itemList.value.length && Object.keys(item).some(key => !item[key])) {
        ElMessage.error("请正确配置国家价格")
        return;
    }
    setCountryPriceApi({
        channel_id: itemObj.id,
        config: JSON.stringify(itemList.value.map(record => {
            return {
                ...record,
                price: Number(record.price)
            }
        }))
    }).then(_ => {
        ElMessage.success("配置成功");
        close();
        emits("success");
    })
}
const open = (row) => {
    addItemDialogVisible.value = true;
    Object.assign(itemObj, row);
    if (row.config.length) {
        itemList.value = row.config;
    } else {
        itemList.value = [{
            country: "",
            price: "",
        }];
    }
}
const close = () => {
    addItemDialogVisible.value = false;
}
defineExpose({
    open,
    close
})
</script>