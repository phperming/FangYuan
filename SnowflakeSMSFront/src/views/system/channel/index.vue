<template>
  <div>
    <el-card v-permission="11">
      <el-form v-model="formData">
        <el-row>
          <el-form-item label="渠道名称">
            <el-input v-model="formData.name" placeholder="请输入渠道名称"></el-input>
          </el-form-item>
          <el-form-item label="状态" style="margin-left: 20px">
            <el-select v-model="formData.status">
              <el-option v-for="item in channelOption" :key="item.id" :value="item.id" :label="item.value">
              </el-option>
            </el-select>
          </el-form-item>
          <el-button type="primary" :icon="Search" style="margin-left: 20px" @click="getChannelList">查询</el-button>
          <el-button type="primary" :icon="FolderAdd" style="margin-left: 20px" @click="
            showDialog({
              id: '',
              name: '',
              channel: '',
              secretkey: '',
              status: true,
              remark: '',
              source_type: 1,
            })
            " v-permission="12">新增渠道</el-button>
        </el-row>
      </el-form>
      <el-table class="channel_table" ref="multipleTableRef" :data="channelList" style="width: 100%"
        :row-style="{ height: '80px' }" v-loading="isLoading">
        <el-table-column type="index" width="80" align="center" label="序号" />
        <el-table-column property="name" label="渠道名称" />
        <el-table-column property="id" label="渠道ID"> </el-table-column>
        <el-table-column property="channel" label="渠道号" />
        <el-table-column property="secretkey" label="密钥" />
        <el-table-column property="curl_ip" label="出口IP" />
        <el-table-column property="currency" label="余额币种" />
        <el-table-column property="req_rate" label="请求转发率" />
        <el-table-column label="取码日志" width="90">
          <template v-slot="{ row }">
            <el-tag size="large" v-if="row.is_fetch_log === 1" class="ml-2" type="warning">开</el-tag>
            <el-tag size="large" v-else class="ml-2" type="info">关</el-tag>
          </template>
        </el-table-column>
        <el-table-column property="source_name" label="渠道来源">
        </el-table-column>
        <el-table-column property="limit_product_name" label="已经限制拿号产品">
        </el-table-column>
        <el-table-column property="status" label="状态">
          <template v-slot="{ row }">
            <el-tag size="large" v-if="row.status" class="ml-2" type="success">启用</el-tag>
            <el-tag size="large" v-else-if="row.status === false" class="ml-2" type="danger">禁用</el-tag>
            <el-tag size="large" v-else-if="row.status === 3" class="ml-2" type="info">已删除</el-tag>
          </template>
        </el-table-column>
        <el-table-column property="remark" label="备注" />
        <el-table-column property="create_time" label="创建时间" />
        <el-table-column label="操作" width="160">
          <template v-slot="{ row }">
            <el-row>
              <el-button text @click="showDialog(row)" v-permission="12" size="small"
                style="color: #409eff">编辑</el-button>
              <el-popconfirm title="确定删除该渠道吗?" width="200" @confirm="deleteChannel(row)">
                <template #reference>
                  <el-button text size="small" v-permission="13" style="color: #409eff">删除</el-button>
                </template>
              </el-popconfirm>
            </el-row>
            <el-button text @click="showAddItemDialog(row)" size="small"
              style="color: #409eff; margin: 0">渠道限制配置</el-button>
            <el-button text @click="countryPriceRef.open(row)" size="small"
              style="color: #409eff; margin: 0">国家价格配置</el-button>
            <el-button text @click="channelCourtyRef.open(row)" size="small"
              style="color: #409eff; margin: 0">渠道国家配置</el-button>
          </template>
        </el-table-column>
      </el-table>
      <el-pagination v-model:current-page="currentPage" v-model:page-size="pageSize" :page-sizes="[10, 20, 50, 100]"
        layout="prev, pager, next, jumper,->,total, sizes" :total="total" @size-change="getChannelList"
        @current-change="getChannelList" />
    </el-card>

    <el-dialog :title="`${addChannelFormData.id === '' ? '新增' : '修改'}渠道`" width="768px" v-model="dialogVisible">
      <el-form label-width="100" ref="channelRef" :model="addChannelFormData" :rules="channelFormRules">
        <el-form-item label="渠道名称" prop="name">
          <el-input style="width: 240px" v-model="addChannelFormData.name" placeholder="请输入渠道名称"></el-input>
        </el-form-item>
        <el-form-item label="渠道号" prop="channel">
          <el-input style="width: 240px" v-model="addChannelFormData.channel" placeholder="请输入渠道号"></el-input>
        </el-form-item>
        <el-form-item label="秘钥" prop="secretkey">
          <el-input style="width: 240px" v-model="addChannelFormData.secretkey" placeholder="请输入密钥"></el-input>
        </el-form-item>
        <el-form-item label="出口IP" prop="curl_ip">
          <el-input style="width: 240px" v-model="addChannelFormData.curl_ip" placeholder="请输入出口IP"></el-input>
        </el-form-item>
        <el-form-item label="余额币种" prop="currency">
          <el-input style="width: 240px" v-model="addChannelFormData.currency" placeholder="请输入余额币种"></el-input>
        </el-form-item>
        <el-form-item label="请求转发率" prop="req_rate">
          <el-input @input="(value) => {
            addChannelFormData.req_rate = validateAndFormatNumber(value, { min: 0, max: 100 })
          }" style="width: 240px" v-model="addChannelFormData.req_rate" placeholder="请输入请求转发率"></el-input>
          <p class="text-sm text-red-500 ml-3">(通过请求的比例，60代表60%的请求有效)</p>
        </el-form-item>
        <el-form-item label="渠道来源">
          <el-radio-group v-model="addChannelFormData.source_type" class="ml-4">
            <el-radio v-for="item in sourceList" :key="item.source_type" :label="item.source_type" size="large">{{
              item.name
            }}</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="状态">
          <el-switch v-model="addChannelFormData.status"></el-switch>
        </el-form-item>
        <el-form-item label="记录取码日志">
          <el-switch v-model="addChannelFormData.is_fetch_log"></el-switch>
        </el-form-item>
        <el-form-item label="备注">
          <el-input v-model="addChannelFormData.remark" placeholder="请输入备注" type="textarea"></el-input>
        </el-form-item>
      </el-form>
      <template #footer>
        <span class="dialog-footer">
          <el-button @click="dialogVisible = false">取消</el-button>
          <el-button type="primary" @click="submitAddChannel">
            {{ `${addChannelFormData.id ? "修改" : "添加"}` }}
          </el-button>
        </span>
      </template>
    </el-dialog>

    <el-dialog v-model="addItemDialogVisible" title="添加项目" width="900" :close-on-click-modal="false"
      :before-close="cancelAddItem">
      <el-form>
        <el-form-item>
          <el-button @click="addItem" type="primary" style="margin-left: 20px">
            <el-icon>
              <Plus />
            </el-icon>
            添加项目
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
                        <el-select v-model="itemList[$index].product_id" class="m-2" placeholder="请选择项目" filterable>
                          <el-option v-for="item in productList" :key="item.product_id" :label="`${item.product_id}-${item.name}`"
                            :value="item.product_id" />
                        </el-select>
                      </el-form-item>
                      <el-row>
                        <el-form-item>
                          <el-input v-model="itemList[$index].channel_limit" placeholder="请输入每天拿号限制"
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
          <el-button @click="cancelAddItem">取消</el-button>
          <el-button type="primary" @click="submitAddItem"> 确定 </el-button>
        </span>
      </template>
    </el-dialog>
    <CountryPriceDialog ref="countryPriceRef" @success="getChannelList"></CountryPriceDialog>
    <ChannelCourty ref="channelCourtyRef" @success="getChannelList"></ChannelCourty>
  </div>
</template>

<script lang="ts">
export default {
  name: "XChannel",
};
</script>

<script setup lang="ts">
import { reactive, ref, onMounted, watch } from "vue";
import {
  getChannelListApi,
  channelAddApi,
  channelDelApi,
  setChannelLimitApi,
  getAllSourceTypeApi,
} from "@/api/system/channel";
import CountryPriceDialog from "./dialog/CountryPrice.vue";
import ChannelCourty from "./dialog/ChannelCourty.vue";
import { Search, FolderAdd, Delete } from "@element-plus/icons-vue";
import { ElMessage } from "element-plus";
import { getProductsListApi } from "@/api/acl/user";
import { numberOnly, validateAndFormatNumber } from "@/utils/common";
const countryPriceRef = ref(null);
const channelCourtyRef = ref(null);
//获取渠道来源
const sourceList = ref([]);
const getAllSourceType = async () => {
  const res = await getAllSourceTypeApi();
  sourceList.value = res.data;
};

//删除渠道
const deleteChannel = async (row) => {
  try {
    await channelDelApi(row.id);
    ElMessage({
      type: "success",
      message: "删除渠道成功",
    });
    getChannelList();
  } catch (error) { }
};

//新增渠道限制配置
const addItemDialogVisible = ref(false);
const addItemRef = ref();
const itemList = ref<any>([]);
const productList = ref([]);
const itemDataForm = reactive<any>({
  channel_id: "",
  config: [
    {
      product_id: "",
      channel_limit: "",
    },
  ],
});

const getProductsList = async () => {
  const res = await getProductsListApi();
  productList.value = res.data;
};
onMounted(getProductsList);

const showAddItemDialog = (row) => {
  itemList.value = row.limit_config;
  itemDataForm.channel_id = row.id;
  addItemDialogVisible.value = true;
};
const submitAddItem = async () => {
  if (itemList.value.length !== 0) {
    if (
      itemList.value[itemList.value.length - 1].product_id === "" ||
      itemList.value[itemList.value.length - 1].channel_limit === ""
    ) {
      ElMessage({
        type: "error",
        message: "请正确配置渠道限制",
      });
      return;
    }
    try {
      await addItemRef.value.validate();
      itemDataForm.config = JSON.stringify(itemList.value);
      await setChannelLimitApi(itemDataForm);
      ElMessage({
        type: "success",
        message: "配置渠道限制成功",
      });
      addItemDialogVisible.value = false;
    } catch (error) { }
    getChannelList();
  } else {
    itemDataForm.config = JSON.stringify(itemList.value);
    await setChannelLimitApi(itemDataForm);
    ElMessage({
      type: "success",
      message: "配置渠道限制成功",
    });
    addItemDialogVisible.value = false;
    getChannelList();
  }
};

const addItem = () => {
  if (!itemList.value.length) {
    itemList.value.push({
      product_id: "",
      channel_limit: "",
    });
  }
  if (
    !itemList.value[itemList.value.length - 1].product_id ||
    !itemList.value[itemList.value.length - 1].channel_limit
  ) {
    return;
  }
  itemList.value.push({
    product_id: "",
    channel_limit: 0,
  });
};

const removeItem = (index) => {
  itemList.value.splice(index, 1);
};

const cancelAddItem = () => {
  getChannelList();
  addItemDialogVisible.value = false;
};

watch(itemList, () => {
  if (itemList.value.length === 0) {
    itemList.value.push({
      product_id: "",
      channel_limit: "",
    });
  }
});
const addItemRules = reactive({
  product_id: [{ required: true, message: "请设置产品", trigger: "blur" }],
  channel_limit: [{ required: true, message: "请设置价格", trigger: "blur" }],
});

//新增或修改渠道
const channelRef = ref();
const dialogVisible = ref(false);
const addChannelFormData = reactive<any>({
  id: "",
  name: "",
  channel: "",
  secretkey: "",
  source_type: 1,
  status: true,
  is_fetch_log: false,
  remark: "",
  curl_ip: "",
  req_rate: 100
});
const showDialog = (row) => {
  dialogVisible.value = true;
  channelRef.value?.clearValidate();
  Object.assign(addChannelFormData, row)
  addChannelFormData.is_fetch_log = row.is_fetch_log == 1;
  getAllSourceType();
};
const submitAddChannel = async () => {
  try {
    let flag = addChannelFormData.status ? 1 : 2;
    addChannelFormData.status = flag;
    addChannelFormData.is_fetch_log = addChannelFormData.is_fetch_log ? 1 : 2;
    await channelAddApi(addChannelFormData);
    ElMessage({
      type: "success",
      message: `${addChannelFormData.id ? "修改" : "新增"}渠道成功`,
    });
    getChannelList();
    dialogVisible.value = false;
  } catch (error) { }
};
const channelFormRules = reactive<any>({
  name: [{ required: true, message: "请输入渠道名称", trigger: "blur" }],
  channel: [{ required: true, message: "请输入渠道号", trigger: "blur" }],
  secretkey: [{ required: true, message: "请输入秘钥", trigger: "blur" }],
  req_rate:[{ required: true, message: "请输入请求转发率", trigger: "blur" }],
  // curl_ip:[{ required: true, message: "请输入出口IP", trigger: "blur" }]
});
//分页查询
const currentPage = ref(1);
const pageSize = ref(10);
const total = ref(0);
const isLoading = ref(false);
const channelList = ref([]);
const formData = reactive({
  name: "",
  status: "",
});
const handleSelectionChange = () => { };
const getChannelList = async () => {
  isLoading.value = true;
  try {
    const res = await getChannelListApi({
      ...formData,
      page: currentPage.value,
      size: pageSize.value,
    });
    channelList.value = res.data.data.map((item) => {
      if (item.status === 1) {
        item.status = true;
      } else if (item.status === 2) {
        item.status = false;
      } else {
        item.status = 3;
      }
      return item;
    });
    total.value = res.data.total;
  } catch (error) { }
  isLoading.value = false;
};
onMounted(getChannelList);

const channelOption = ref([
  {
    id: 0,
    value: "全部",
  },
  {
    id: 1,
    value: "启用",
  },
  {
    id: 2,
    value: "禁用",
  },
  {
    id: 3,
    value: "已删除",
  },
]);
</script>

<style lang="scss" scoped>
.channel_table {
  margin: 20px 0;
}
</style>
