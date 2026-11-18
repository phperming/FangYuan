<template>
  <div>
    <el-card v-permission="70">
      <el-form v-model="formData">
        <el-row>
          <el-form-item label="产品ID" style="margin-left: 20px">
            <el-input
              v-model="formData.product_id"
              placeholder="请输入产品ID"
            ></el-input>
          </el-form-item>
          <el-button
            type="primary"
            :icon="Search"
            style="margin-left: 20px"
            @click="getKeyList"
            >查询</el-button
          >
          <div style="margin-top:5px;margin-left:20px;font-size:14px;">可用国家数：{{ total }}</div>
        </el-row>
      </el-form>
      <el-table
        class="channel_table"
        ref="multipleTableRef"
        :data="keyList"
        style="width: 100%"
        :row-style="{ height: '80px' }"
        v-loading="isLoading"
      >
        <el-table-column type="selection" width="55" />
        <el-table-column property="country_code" label="国家编码" />
        <el-table-column property="product_id" label="产品ID">
        </el-table-column>
        <el-table-column property="source_type" label="资源方">
        </el-table-column>
        <el-table-column property="key" label="redis键值"> </el-table-column>
        <el-table-column property="num" label="	可用数量"> </el-table-column>
      </el-table>
    </el-card>
  </div>
</template>

<script lang="ts">
export default {
  name: "XPool",
};
</script>

<script lang="ts" setup>
import { reactive, ref, onMounted } from "vue";
import { getKeyListApi } from "@/api/system/number";
import { getCountryListApi } from "@/api/acl/user";
import { Search, FolderAdd } from "@element-plus/icons-vue";
import { ElMessage } from "element-plus";

//获取国家
const countryList = ref([]);
const getCountryList = async () => {
  const res = await getCountryListApi({ is_used: 1 });
  countryList.value = res.data;
};

//分页查询
const currentPage = ref(1);
const pageSize = ref(999);
const total = ref(0);
const isLoading = ref(false);
const keyList = ref([]);
const formData = reactive({
  product_id: "",
});
const handleSelectionChange = () => {};
const getKeyList = async () => {
  isLoading.value = true;
  try {
    const res = await getKeyListApi({
      ...formData,
      page: currentPage.value,
      size: pageSize.value,
    });
    keyList.value = res.data.data;
    total.value = res.data.total;
  } catch (error) {}
  isLoading.value = false;
};
onMounted(getKeyList);
</script>

<style lang="scss" scoped>
.channel_table {
  margin: 20px 0;
}
</style>
