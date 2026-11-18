<template>
  <el-card v-permission="76">
    <el-table
      :data="productStatsList"
      v-loading="isLoading"
      :row-style="{ height: '80px' }"
    >
      <el-table-column type="selection" width="55" />
      <el-table-column prop="product_id" label="产品ID"></el-table-column>
      <el-table-column prop="product_name" label="产品名称"></el-table-column>
      <el-table-column prop="num" label="	可用号码数"></el-table-column>
    </el-table>
    <el-pagination
      v-model:current-page="currentPage"
      v-model:page-size="pageSize"
      :page-sizes="[10, 20, 50, 100]"
      layout="prev, pager, next, jumper,->,total, sizes"
      :total="total"
      @size-change="getProductStatsList"
      @current-change="getProductStatsList"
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
import { productStatsListApi } from "@/api/phone/productStatsList";
import { ElMessage } from "element-plus";

const BASE_URL = import.meta.env.VITE_API_URL;

//多选事件
const handleSelectionChange = () => {};

//重置
const reset = () => {
  (formData.country_code = ""), (formData.status = ""), getProductStatsList();
};

//分页展示注册数据
const currentPage = ref(1);
const pageSize = ref(10);
const total = ref(0);
const formData = reactive({
  country_code: "",
  status: "",
});
const productStatsList = ref<any>([]);
const isLoading = ref(false);
const getProductStatsList = async () => {
  isLoading.value = true;
  try {
    const res = await productStatsListApi({
      ...formData,
      page: currentPage.value,
      size: pageSize.value,
    });
    productStatsList.value = res.data.data;
    total.value = res.data.total;
  } catch (error) {}
  isLoading.value = false;
};

onMounted(getProductStatsList);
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
