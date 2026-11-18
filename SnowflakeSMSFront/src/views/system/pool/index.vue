<template>
  <div>
    <el-card v-permission="70">
      <el-form v-model="formData">
        <el-row>
          <el-form-item label="状态" style="margin-left: 20px">
            <el-select v-model="formData.status">
              <el-option
                v-for="item in channelOption"
                :key="item.id"
                :value="item.id"
                :label="item.value"
              >
              </el-option>
            </el-select>
          </el-form-item>
          <el-button
            type="primary"
            :icon="Search"
            style="margin-left: 20px"
            @click="getPoolList"
            >查询</el-button
          >
          <el-button
            type="success"
            :icon="FolderAdd"
            style="margin-left: 20px"
            @click="
              showDialog({
                id: '',
                country_code: '',
                thread_num: '',
                status: 1,
              })
            "
            v-permission="71"
            >新增拿码配置</el-button
          >
        </el-row>
      </el-form>
      <el-table
        class="channel_table"
        ref="multipleTableRef"
        :data="poolList"
        style="width: 100%"
        :row-style="{ height: '80px' }"
        v-loading="isLoading"
      >
        <el-table-column type="selection" width="55" />
        <el-table-column property="id" label="配置ID"> </el-table-column>
        <el-table-column property="country_code" label="国家编码" />
        <el-table-column property="thread_num" label="线程数">
        </el-table-column>
        <el-table-column property="status" label="状态">
          <template v-slot="{ row }">
            <el-tag
              size="large"
              v-if="row.status === 1"
              class="ml-2"
              type="success"
              >生效</el-tag
            >
            <el-tag
              size="large"
              v-if="row.status === 2"
              class="ml-2"
              type="danger"
              >未生效</el-tag
            >
          </template>
        </el-table-column>
        <el-table-column property="create_time" label="创建时间" />
        <el-table-column label="操作">
          <template v-slot="{ row }">
            <el-button
              text
              @click="showDialog(row)"
              v-permission="71"
              size="small"
              style="color: #409eff"
              >编辑</el-button
            >
          </template>
        </el-table-column>
      </el-table>
      <el-pagination
        v-model:current-page="currentPage"
        v-model:page-size="pageSize"
        :page-sizes="[10, 20, 50, 100]"
        layout="prev, pager, next, jumper,->,total, sizes"
        :total="total"
        @size-change="getPoolList"
        @current-change="getPoolList"
      />
    </el-card>

    <el-dialog
      :title="`${addPoolFormData.id === '' ? '新增' : '修改'}拿码配置`"
      width="768px"
      v-model="dialogVisible"
    >
      <el-form
        label-width="80"
        ref="channelRef"
        :model="addPoolFormData"
        :rules="poolFormRules"
      >
        <el-form-item label="国家编码" prop="country_code">
          <el-select v-model="addPoolFormData.country_code" filterable>
            <el-option
              v-for="item in countryList"
              :key="item.id"
              :value="item.id"
              :label="item.name"
            >
            </el-option>
          </el-select>
        </el-form-item>
        <el-form-item label="线程数" prop="thread_num">
          <el-input
            style="width: 240px"
            v-model="addPoolFormData.thread_num"
            placeholder="请输入线程数"
          ></el-input>
        </el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="addPoolFormData.status" class="ml-4">
            <el-radio :label="1" size="large">生效</el-radio>
            <el-radio :label="2" size="large">未生效</el-radio>
          </el-radio-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <span class="dialog-footer">
          <el-button @click="dialogVisible = false">取消</el-button>
          <el-button type="primary" @click="submitAddPool">
            {{ `${addPoolFormData.id ? "修改" : "添加"}` }}
          </el-button>
        </span>
      </template>
    </el-dialog>
  </div>
</template>

<script lang="ts">
export default {
  name: "XPool",
};
</script>

<script lang="ts" setup>
import { reactive, ref, onMounted } from "vue";
import { getPoolListApi, addPoolApi } from "@/api/system/pool";
import { getCountryListApi } from "@/api/acl/user";
import { Search, FolderAdd } from "@element-plus/icons-vue";
import { ElMessage } from "element-plus";

//获取国家
const countryList = ref([]);
const getCountryList = async () => {
  const res = await getCountryListApi({ is_used: 1 });
  countryList.value = res.data;
};

//新增或修改渠道
const channelRef = ref();
const dialogVisible = ref(false);
const addPoolFormData = reactive<any>({
  id: "",
  country_code: "",
  thread_num: "",
  status: 1,
});
const showDialog = (row) => {
  channelRef.value?.clearValidate();
  addPoolFormData.id = row.id;
  addPoolFormData.country_code = row.country_code;
  addPoolFormData.thread_num = row.thread_num;
  addPoolFormData.status = row.status;
  getCountryList();
  dialogVisible.value = true;
};
const submitAddPool = async () => {
  await channelRef.value.validate();
  try {
    await addPoolApi(addPoolFormData);
    ElMessage({
      type: "success",
      message: `${addPoolFormData.id ? "修改" : "新增"}拿码配置成功`,
    });
    getPoolList();
    dialogVisible.value = false;
  } catch (error) {}
};
const poolFormRules = reactive<any>({
  country_code: [{ required: true, message: "请选择国家", trigger: "blur" }],
  thread_num: [{ required: true, message: "请输入线程数", trigger: "blur" }],
});
//分页查询
const currentPage = ref(1);
const pageSize = ref(10);
const total = ref(0);
const isLoading = ref(false);
const poolList = ref([]);
const formData = reactive({
  status: 0,
});
const handleSelectionChange = () => {};
const getPoolList = async () => {
  isLoading.value = true;
  try {
    const res = await getPoolListApi({
      ...formData,
      page: currentPage.value,
      size: pageSize.value,
    });
    poolList.value = res.data.data;
    total.value = res.data.total;
  } catch (error) {}
  isLoading.value = false;
};
onMounted(getPoolList);

const channelOption = ref([
  {
    id: 0,
    value: "全部",
  },
  {
    id: 1,
    value: "生效",
  },
  {
    id: 2,
    value: "未生效",
  },
]);
</script>

<style lang="scss" scoped>
.channel_table {
  margin: 20px 0;
}
</style>
