<template>
    <el-dialog v-model="dialogVisible" title="添加项目" width="1200" :close-on-click-modal="false">
        <el-form>
            <el-form-item>
                <el-button @click="addItem" type="primary">
                    <el-icon>
                        <Plus />
                    </el-icon>
                    新增
                </el-button>
            </el-form-item>
            <el-form-item>
                <el-table :data="itemList" row-key="product_id" :expand-row-keys="expands">
                    <el-table-column type="index" label="序号" align="center" width="60" />
                    <el-table-column label="项目">
                        <template #default="{ row }">
                            <el-select v-model="row.product_id" class="m-2 w-[200px]" placeholder="请选择项目" filterable>
                                <el-option v-for="item in productList" :key="item.product_id" :label="`${item.product_id}-${item.name}`"
                                    :value="item.product_id" />
                            </el-select>
                        </template>
                    </el-table-column>
                    <el-table-column label="价格">
                        <template #default="{ row }">
                            <el-input v-model="row.price" placeholder="请输入价格(单位:分)" type="number"></el-input>
                        </template>
                    </el-table-column>
                    <el-table-column label="每天拿号限制">
                        <template #default="{ row }">
                            <el-input v-model="row.max_limit" placeholder="每天拿号限制（0：不限制）" type="number"></el-input>
                        </template>
                    </el-table-column>
                    <el-table-column type="expand">
                    <template #default="{ row }">
                      <div class="flex flex-col w-[700px] pl-[80px]" v-if="expandType == 'channel'">
                        <el-button class="w-[60px]" type="success" @click="handleAdd(row)">新增</el-button>
                        <el-table class="mt-4 mb-6" :data="row.channel" row-class-name="h-[60px]">
                          <el-table-column type="index" label="序号" align="center" width="60" />
                          <el-table-column label="渠道">
                            <template #default="{ row }">
                              <el-select class="w-[200px]" placeholder="请选择渠道" v-model="row.channel_ids"
                                         multiple>
                                <el-option v-for="item in channelList" :key="item.id" :label="item.name"
                                           :value="item.id">
                                </el-option>
                              </el-select>
                            </template>
                          </el-table-column>
                          <el-table-column label="比重">
                            <template #default="{ row }">
                              <el-input v-model="row.weight" class="w-[200px]"
                                        placeholder="比重(输入0-100的值)"></el-input>
                            </template>
                          </el-table-column>
                          <el-table-column label="操作" :width="100">
                            <template #default="{ $index }">
                              <el-button type="danger" :icon="Delete"
                                         @click="removeChannelItem(row, $index)"></el-button>
                            </template>
                          </el-table-column>
                        </el-table>
                      </div>

                      <div class="flex flex-col w-[700px] pl-[80px]" v-if="expandType == 'price'">
                        <el-button class="w-[60px]" type="success" @click="handleAddCountry(row)">新增</el-button>
                        <el-table class="mt-4 mb-6" :data="row.country_price" row-class-name="h-[60px]">
                          <el-table-column type="index" label="序号" align="center" width="60" />
                          <el-table-column label="国家">
                            <template #default="{ row }">
                              <el-select class="w-[200px]" placeholder="请选择国家" filterable v-model="row.country_ids"
                                         multiple>
                                <el-option v-for="item in countryList" :key="item.id" :label="item.name"
                                           :value="item.id">
                                </el-option>
                              </el-select>
                            </template>
                          </el-table-column>
                          <el-table-column label="价格">
                            <template #default="{ row }">
                              <el-input v-model="row.price" class="w-[200px]"
                                        placeholder="请输入价格(单位:分)" type="number"></el-input>
                            </template>
                          </el-table-column>
                          <el-table-column label="操作" :width="100">
                            <template #default="{ $index }">
                              <el-button type="danger" :icon="Delete"
                                         @click="removeChannelItem(row, $index)"></el-button>
                            </template>
                          </el-table-column>
                        </el-table>
                      </div>
                    </template>
                  </el-table-column>
                    <el-table-column label="操作" width="350">
                        <template #default="{ row, $index }">
                            <el-button type="primary" @click="handleExpand(row,'channel')">
                                <div class="flex items-center gap-x-1">
                                    <span>配置渠道</span>
                                    <el-icon>
                                        <ArrowDown v-if="!expands.includes(row.product_id)" />
                                        <ArrowUp v-else />
                                    </el-icon>
                                </div>
                            </el-button>
                          <el-button type="success" @click="handleExpand(row,'price')">
                            <div class="flex items-center gap-x-1">
                              <span>配置国家价格</span>
                              <el-icon>
                                <ArrowDown v-if="!expands.includes(row.country_code)" />
                                <ArrowUp v-else />
                              </el-icon>
                            </div>
                          </el-button>
                            <el-button type="danger" :icon="Delete" style="margin-left: 20px"
                                @click="removeItem($index)"></el-button>
                        </template>
                    </el-table-column>
                </el-table>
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
<script lang="ts" setup>
import { Delete, Plus } from "@element-plus/icons-vue";
import { ref, reactive, defineProps } from 'vue';
import { setUserPriceApi } from "@/api/acl/user";
import { ElMessage } from "element-plus";
import { ArrowDown, ArrowUp } from "@element-plus/icons-vue";
const formData = reactive<any>({});
const itemList = ref<any>([]);
const expands = ref([]);
const expandType = ref("")
const emits = defineEmits(["success"]);
defineProps({
    productList: {
        type: Array<any>,
        required: true
    },
    channelList: {
        type: Array<any>,
        required: true
    },
  countryList: {
    type: Array<any>,
    required: false
  }
})
const dialogVisible = ref(false);
const addItemRules = reactive({
    country_id: [{ required: true, message: "请设置产品", trigger: "blur" }],
    price: [{ required: true, message: "请设置价格", trigger: "blur" }],
});
function handleSubmit() {
    setUserPriceApi({
        user_id: formData.id,
        config: JSON.stringify(itemList.value.map(record => {
            const { product_id, price, max_limit } = record;
            return {
                product_id,
                price,
                max_limit,
                channel: record.channel.map(item => {
                    const { weight } = item;
                    return {
                        weight,
                        channel_ids: item.channel_ids.join(",")
                    }
                }),
                country_price: (record.country_price ?? []).map(item => {
                  const { price } = item;
                  return {
                    price,
                    country_ids: item.country_ids.join(",")
                  }
                }),
            }
        }))
    }).then(_ => {
        ElMessage.success("修改成功")
        close();
        emits("success");
    })
}
function handleExpand(row,type) {
    expandType.value = type
    console.log('row::', row)
    if (expands.value.includes(row.product_id)) {
        expands.value = expands.value.filter((val) => val !== row.product_id);
    } else {
        expands.value = []; // 如果需要手风琴效果，清空数组
        expands.value.push(row.product_id);
    }
    console.log('expands::', expands.value)
}

// 新增渠道
function handleAdd(row) {
    console.log('row.channel::',row.channel)
    if (!row.channel) {
        row.channel = [];
    }
    row.channel.push({
        channel_ids: [],
        weight: ""
    })
}

function handleAddCountry(row) {
  console.log('row.country_price::',row.country_price)
  if (!row.country_price) {
    row.country_price = [];
  }
  row.country_price.push({
    country_ids: [],
    price: ""
  })
}
function open(row) {
    itemList.value = row.price_config.map(record => {
        return {
            ...record,
            channel: record.channel.map(item => {
                return {
                    ...item,
                    channel_ids: item.channel_ids?.split(",").map(record => parseInt(record))
                }
            }),
          country_price:(record.country_price ?? []).map(item => {
            return {
              ...item,
              country_ids: item.country_ids?.split(",")
            }
          })
        }
    });
    Object.assign(formData, row);
    dialogVisible.value = true;
}
function close() {
    dialogVisible.value = false;
}
function removeChannelItem(row, index) {
    row.channel.splice(index, 1);
}
const removeItem = (index) => {
    itemList.value.splice(index, 1);
};
const addItem = () => {
    if (!itemList.value.length) {
        itemList.value.push({
            product_id: "",
            channel_ids: "",
            price: "",
            max_limit: "",
        });
    }
    if (
        !itemList.value[itemList.value.length - 1].product_id ||
        !itemList.value[itemList.value.length - 1].channel_ids ||
        !itemList.value[itemList.value.length - 1].price
    ) {
        return;
    }
    itemList.value.push({
        product_id: "",
        channel_ids: "",
        price: "",
        max_limit: 0,
    });
};
defineExpose({
    open,
    close
})
</script>
<style scoped>
:deep(.el-table__expand-icon) {
    visibility: hidden;
    /* 或者使用 display: none; */
}
</style>