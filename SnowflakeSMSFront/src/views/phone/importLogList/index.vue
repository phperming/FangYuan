<template>
  <el-card v-permission="68">
    <el-table :data="importLogList" v-loading="isLoading">
      <el-table-column type="selection" width="55" />
      <el-table-column
        type="index"
        label="序号"
        width="80"
        align="center"
      ></el-table-column>
      <el-table-column prop="username" label="用户名"></el-table-column>
      <el-table-column prop="product_id" label="产品ID"></el-table-column>
      <el-table-column prop="file_url" label="导入文件路径">
        <template v-slot="{ row }">
          <el-button
            style="color: #409eff"
            text
            :disabled="row.file_url === ''"
            @click="downloadRecord(row.file_url, row.username, 1)"
            >下载记录</el-button
          >
        </template>
      </el-table-column>
      <el-table-column prop="fail_url" label="失败文件路径">
        <template v-slot="{ row }">
          <el-button
            style="color: #409eff"
            text
            :disabled="row.fail_url === ''"
            @click="downloadRecord(row.fail_url, row.username, 2)"
            >下载记录</el-button
          >
        </template>
      </el-table-column>
      <el-table-column prop="total_num" label="总数量"></el-table-column>
      <el-table-column prop="success_num" label="成功数量"></el-table-column>
      <el-table-column
        prop="create_time"
        label="创建时间"
        width="100"
      ></el-table-column>
      <el-table-column label="操作">
        <template v-slot="{ row }">
          <el-popconfirm
            title="删除记录同时会删除号码池数据，确定删除吗？"
            width="200"
            @confirm="delImportPhone(row.id)"
          >
            <template #reference>
              <el-button size="small" text style="color: #409eff"
                >删除</el-button
              >
            </template>
          </el-popconfirm>
        </template>
      </el-table-column>
    </el-table>
    <el-pagination
      v-model:current-page="currentPage"
      v-model:page-size="pageSize"
      :page-sizes="[10, 20, 50, 100]"
      layout="prev, pager, next, jumper,->,total, sizes"
      :total="total"
      @size-change="getOrderStatList"
      @current-change="getOrderStatList"
    />
  </el-card>
</template>

<script lang="ts">
export default {
  name: "XStatistics",
};
</script>

<script lang="ts" setup>
import { ref, reactive, onMounted } from "vue";
import { Search } from "@element-plus/icons-vue";
import {
  getImportLogListApi,
  delImportPhoneApi,
} from "@/api/phone/importLogList";
import { ElMessage } from "element-plus";
import { downloadFile } from "@/utils/download";

const BASE_URL = import.meta.env.VITE_API_URL;

//删除记录
const delImportPhone = async (id) => {
  try {
    const res = await delImportPhoneApi({ id });
    ElMessage({
      type: "success",
      message: res.tips,
    });
    getOrderStatList();
  } catch (error) {}
};

//多选事件
const handleSelectionChange = () => {};

//重置
const reset = () => {
  (formData.country_code = ""), (formData.status = ""), getOrderStatList();
};

//下载文件
const downloadRecord = (url, username, type) => {
  const fileType = url.split(".").pop();
  if (type === 1) {
    downloadFile(BASE_URL + url, `${username}注册成功记录.${fileType}`);
  } else if (type === 2) {
    downloadFile(BASE_URL + url, `${username}注册失败记录.${fileType}`);
  }
};

//分页展示注册数据
const currentPage = ref(1);
const pageSize = ref(10);
const total = ref(0);
const formData = reactive({
  country_code: "",
  status: "",
});
const importLogList = ref<any>([]);
const isLoading = ref(false);
const getOrderStatList = async () => {
  isLoading.value = true;
  try {
    const res = await getImportLogListApi({
      ...formData,
      page: currentPage.value,
      size: pageSize.value,
    });
    importLogList.value = res.data.data;
    total.value = res.data.total;
  } catch (error) {}
  isLoading.value = false;
};

onMounted(getOrderStatList);
const statusOpiton = ref([
  {
    value: "",
    label: "全部",
  },
  {
    value: 0,
    label: "未使用",
  },
  {
    value: 1,
    label: "使用中",
  },
]);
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
