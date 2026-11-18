<template>
    <el-dialog :destroy-on-close="true" v-model="dialogVisible" title="精细运营" width="680">
        <el-form :model="formData" label-position="top" :rules="rules">
            <el-form-item label="选择产品" prop="product_id">
                <el-select filterable v-model="formData.product_id" class="w-[200px]">
                    <el-option v-for="item in productList" :key="item.product_id" :label="`${item.product_id}-${item.name}`"
                        :value="item.product_id" />
                </el-select>
            </el-form-item>
            <el-form-item label="" class="border-b-[#F7F7F7] border-b-2 pb-6">
                <template #label>
                    <div class="">
                        <div class="flex items-center gap-x-1">
                            <Icon class="!text-base" icon="icon-park:triangle"></Icon>
                            <span class="font-semibold">渠道国家配置</span>
                        </div>
                        <span>（针对用户渠道过滤国家数据，如：US表示不拿美国的号码）</span>
                    </div>
                </template>
                <div class="w-full flex flex-col">
                    <el-button class="w-[60px]" type="success" @click="handleAddChannel">新增</el-button>
                    <el-table class="mt-4 mb-6" :data="formData.channelList" row-class-name="h-[60px]">
                        <el-table-column type="index" label="序号" align="center" width="60" />
                        <el-table-column label="渠道">
                            <template #default="{ row }">
                                <el-select class="w-[200px]" v-model="row.channel_ids" multiple>
                                    <el-option v-for="item in channelList" :key="item.id" :label="item.name"
                                        :value="item.id">
                                    </el-option>
                                </el-select>
                            </template>
                        </el-table-column>
                        <el-table-column label="国家">
                            <template #default="{ row }">
                                <el-select class="w-[200px]" v-model="row.country" multiple>
                                    <el-option v-for="item in countryList" :key="item.id" :label="item.name"
                                        :value="item.id">
                                    </el-option>
                                </el-select>
                            </template>
                        </el-table-column>
                        <el-table-column label="操作" :width="100">
                            <template #default="{ row, $index }">
                                <el-button type="danger" @click="handleDelChannel(row, $index)">删除</el-button>
                            </template>
                        </el-table-column>
                    </el-table>
                    <el-button class="w-[60px] self-end" type="primary" @click="handleSaveChannel">保存</el-button>
                </div>
            </el-form-item>
            <el-form-item label="">
                <template #label>
                    <div class="">
                        <div class="flex items-center gap-x-1">
                            <Icon class="!text-base" icon="icon-park:triangle"></Icon>
                            <span class="font-semibold">客户国家限制</span>
                        </div>
                        <span>（指定国家设置响应概率，如：US 设置 60 表示 用户请求美国的请求按60%的概率响应，AA-混合表示针对不传国家的请求，ALL-所有表示针对所有请求）</span>
                    </div>
                </template>
                <div class="w-full flex flex-col">
                    <el-button class="w-[60px]" type="success" @click="handleAddCountry">新增</el-button>
                    <el-table class="mt-4 mb-6" :data="formData.countryList" row-class-name="h-[60px]">
                        <el-table-column type="index" label="序号" align="center" width="60" />
                        <el-table-column label="国家">
                            <template #default="{ row }">
                                <el-select class="w-[200px]" v-model="row.country" multiple>
                                    <el-option v-for="item in countryList" :key="item.id" :label="item.name"
                                        :value="item.id">
                                    </el-option>
                                </el-select>
                            </template>
                        </el-table-column>
                        <el-table-column label="响应概率">
                            <template #default="{ row }">
                                <el-input @input="numberOnly(row, 'weight', { min: 0, max: 100 })" v-model="row.weight"
                                    class="w-[200px]" placeholder="请输入0-100的值"></el-input>
                            </template>
                        </el-table-column>
                        <el-table-column label="操作" :width="100">
                            <template #default="{ row, $index }">
                                <el-button type="danger" @click="handleDelCountry(row, $index)">删除</el-button>
                            </template>
                        </el-table-column>
                    </el-table>
                    <el-button class="w-[60px] self-end" type="primary" @click="handleSaveCountry">保存</el-button>
                </div>
            </el-form-item>
        </el-form>
    </el-dialog>
</template>
<script lang="ts" setup>
import { reactive, ref, watch } from 'vue';
import { getUserProductApi, getUserChannelApi, setChannelCountryConfigApi, getCountryListApi, setCountryWeightConfigApi } from "@/api/acl/user";
import { numberOnly } from "@/utils/common";
import { ElMessage } from 'element-plus';
import { cloneDeep } from 'lodash';
import { Icon } from '@iconify/vue';
const emits = defineEmits(["success"]);
const dialogVisible = ref(false);
const productList = ref([]);
const channelList = ref([]);
const countryList = ref([]);
let chn_cfg = ref([]);
let nw_cfg = reactive({});
const initFormData = reactive({
    user_id: "",
    product_id: "",
    countryList: [],
    channelList: []
});
const formData = reactive(cloneDeep(initFormData));
const rules = reactive({
    product_id: [{
        required: true, message: '请选择产品', trigger: 'blur'
    }]
})
// 保存新增客户国家限制
function handleSaveCountry() {
    const { user_id, product_id, countryList } = formData;
    setCountryWeightConfigApi({
        user_id,
        product_id,
        config: !countryList.length ? "" : JSON.stringify(countryList.map(record => {
            return {
                weight: record.weight,
                country: record.country.join(",")
            }
        }))
    }).then(_ => {
        ElMessage.success("保存成功!")
        emits('success', formData.user_id);
    })
}
// 保存新增渠道国家配置
function handleSaveChannel() {
    const { user_id, product_id, channelList } = formData;
    setChannelCountryConfigApi({
        user_id,
        product_id,
        config: !channelList.length ? "" : JSON.stringify(channelList.map(record => {
            return {
                country: record.country.join(","),
                channel_ids: record.channel_ids.join(",")
            }
        }))
    }).then(_ => {
        ElMessage.success("保存成功!")
        emits('success', formData.user_id);
    })
}
function handleDelCountry(row, index) {
    formData.countryList.splice(index, 1);
}
function handleDelChannel(row, index) {
    formData.channelList.splice(index, 1);
}
// 新增客户国家限制
function handleAddCountry() {
    if (!formData.product_id) {
        ElMessage.warning("请选择产品");
        return;
    }
    if (formData.countryList.some(record => Object.keys(record).some(key => record[key] !== 0 && !record[key]))) {
        ElMessage.warning("请完成国家配置设置");
        return;
    }
    formData.countryList.push({
        country: "",
        weight: "",
    });
}
// 新增渠道国家配置
function handleAddChannel() {
    if (!formData.product_id) {
        ElMessage.warning("请选择产品");
        return;
    }
    if (formData.channelList.some(record => Object.keys(record).some(key => record[key] !== 0 && !record[key]))) {
        ElMessage.warning("请完成渠道国家配置");
        return;
    }
    formData.channelList.push({
        channel_ids: "",
        country: "",
    });
}
function open(row) {
    if (!dialogVisible.value) {
        Object.assign(formData, cloneDeep(initFormData));
        dialogVisible.value = true;
    }
    requestAnimationFrame(() => {
        Object.assign(formData, {
            ...formData,
            user_id: row.id
        })
        getUserProductApi({
            user_id: row.id
        }).then(res => {
            productList.value = res.data;
            if (!formData.product_id) {
                formData.product_id = productList.value[0]?.product_id;
            }
        })
        getCountryListApi({
            is_used: 1,
            is_add_all: 1
        }).then(res => {
            console.log('res::', res)
            countryList.value = res.data;
        })
        chn_cfg = reactive(row.chn_cfg);
        nw_cfg = reactive(row.nw_cfg);
    })
}
function close() {
    dialogVisible.value = false;
}
function getUserChannel() {
    getUserChannelApi({
        user_id: formData.user_id,
        product_id: formData.product_id
    }).then(res => {
        channelList.value = res.data;
    })
}
// 产品渠道配置
function getChannelConfig() {
    if (!chn_cfg?.hasOwnProperty(formData.product_id)) return;
    const newList = chn_cfg[formData.product_id].map(record => {
        return {
            ...record,
            channel_ids: record.channel_ids.split(",").map(record => parseInt(record)),
            country: record.country.split(",")
        }
    });
    formData.channelList = newList;
}
// 格式化渠道国家配置
function getCountryConfig() {
    if (!nw_cfg?.hasOwnProperty(formData.product_id)) return;
    const newList = nw_cfg[formData.product_id].map(record => {
        return {
            ...record,
            country: record.country.split(",").map(record => record)
        }
    });
    formData.countryList = newList;
}
watch(() => formData.product_id, (newVal) => {
    if (!newVal) return;
    formData.channelList.splice(0);
    formData.countryList.splice(0);
    getUserChannel();
    getChannelConfig();
    getCountryConfig();
}, {
    deep: true,
    immediate: true
})
defineExpose({
    open,
    close
})
</script>
<style scoped>
.bullet-point::before {
    content: "•";
    /* 或者使用 Unicode 字符 "\2022" */
    color: red;
    font-size: 24px;
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
}

.bullet-point {
    font-family: Arial, sans-serif;
    /* 设置字体 */
}
</style>