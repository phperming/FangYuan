<template>
  <div>
    <el-card v-permission="57">
      <el-form v-model="formData">
        <el-row>
          <el-form-item label="渠道名称">
            <el-input
              v-model="formData.name"
              placeholder="请输入渠道名称"
            ></el-input>
          </el-form-item>
          <el-button
            type="primary"
            :icon="Search"
            style="margin-left: 20px"
            @click="getChannelList"
            >查询</el-button
          >
          <el-button
            type="success"
            :icon="FolderAdd"
            style="margin-left: 20px"
            @click="
              showDialog({
                id: '',
                name: '',
                channel: '',
                secretkey: '',
                status: true,
                remark: '',
                source_type: 1,
              })
            "
            v-permission="12"
            >新增渠道</el-button
          >
          <el-button
            type="primary"
            @click="updateTime"
            style="margin-right: 12px"
            :icon="Refresh"
            v-permission="61"
            >同步余额</el-button
          >
          <span style="line-height: 32px">(上次同步时间: {{ lastTime }})</span>
        </el-row>
      </el-form>
      <el-table
        class="channel_table"
        ref="multipleTableRef"
        :data="channelList"
        style="width: 100%"
        :row-style="{ height: '80px' }"
        v-loading="isLoading"
      >
        <el-table-column type="index" width="80" align="center" label="序号" />
        <el-table-column property="name" label="渠道名称" />
        <el-table-column property="source_account" label="资源方账号" />
        <el-table-column
          property="source_password"
          label="资源方密码（加密）"
        />
        <el-table-column property="source_score" label="资源方账号余额" />
        <el-table-column
          property="sync_time"
          label="同步时间"
          width="100"
        />
        <el-table-column property="sync_msg" label="余额同步信息" />
        <el-table-column property="source_type" label="渠道来源">
          <template v-slot="{ row }">
            <span v-if="row.source_type === 1">资源方一</span>
            <span v-else-if="row.source_type === 2">资源方二</span>
            <span v-else-if="row.source_type === 3">资源方三</span>
            <span v-else-if="row.source_type === 15">资源方十五</span>
          </template>
        </el-table-column>
        <el-table-column property="remark" label="备注" />
        <el-table-column property="create_time" label="创建时间" width="100" />
        <el-table-column label="操作">
          <template v-slot="{ row }">
            <el-button
              text
              @click="showDialog(row)"
              v-permission="12"
              size="small"
              style="color: #409eff"
              >编辑</el-button
            >
            <el-popconfirm
              title="确定删除该渠道吗?"
              width="200"
              @confirm="deleteChannel(row)"
            >
              <template #reference>
                <el-button
                  text
                  size="small"
                  v-permission="13"
                  style="color: #409eff"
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
        @size-change="getChannelList"
        @current-change="getChannelList"
      />
    </el-card>

    <el-dialog
      :title="`${addChannelFormData.id === '' ? '新增' : '修改'}渠道`"
      width="768px"
      v-model="dialogVisible"
    >
      <el-form
        label-width="80"
        ref="channelRef"
        :model="addChannelFormData"
        :rules="channelFormRules"
      >
        <el-form-item label="渠道名称" prop="name" label-width="130">
          <el-input
            style="width: 240px"
            v-model="addChannelFormData.name"
            placeholder="请输入渠道名称"
          ></el-input>
        </el-form-item>
        <el-form-item
          label="资源方账号"
          prop="source_account"
          label-width="130"
        >
          <el-input
            style="width: 240px"
            v-model="addChannelFormData.source_account"
            placeholder="请输入资源方账号"
          ></el-input>
        </el-form-item>
        <el-form-item
          label="资源方密码(加密)"
          prop="source_password"
          label-width="130"
        >
          <el-input
            style="width: 240px"
            v-model="addChannelFormData.source_password"
            placeholder="请输入资源方密码"
          ></el-input>
        </el-form-item>
        <el-form-item label="渠道来源" label-width="130">
          <el-radio-group v-model="addChannelFormData.source_type" class="ml-4">
            <el-radio :label="1" size="large">资源方一</el-radio>
            <el-radio :label="2" size="large">资源方二</el-radio>
            <el-radio :label="3" size="large">资源方三</el-radio>
            <el-radio :label="15" size="large">资源方十五</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="备注" label-width="130">
          <el-input
            v-model="addChannelFormData.remark"
            placeholder="请输入备注"
            type="textarea"
          ></el-input>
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
  </div>
</template>

<script lang="ts">
export default {
  name: "XChannel",
};
</script>

<script lang="ts" setup>
import { reactive, ref, onMounted } from "vue";
import {
  getChannelScoreListApi,
  channelScoreDelApi,
  channelScoreAddApi,
  getSourceScoreApi,
} from "@/api/system/balance";
import { Search, FolderAdd, Refresh } from "@element-plus/icons-vue";
import { ElMessage } from "element-plus";

//更新时间
const lastTime = ref("");
const updateTime = async () => {
  await getSourceScoreApi();
  ElMessage({
    type: "success",
    message: "同步余额成功",
  });
  getChannelList();
};

//删除渠道
const deleteChannel = async (row) => {
  try {
    await channelScoreDelApi(row.id);
    ElMessage({
      type: "success",
      message: "删除渠道成功",
    });
    getChannelList();
  } catch (error) {}
};
//新增或修改渠道
const channelRef = ref();
const dialogVisible = ref(false);
const addChannelFormData = reactive<any>({
  id: "",
  name: "",
  source_account: "",
  source_password: "",
  source_type: 1,
  remark: "",
});
const showDialog = (row) => {
  dialogVisible.value = true;
  channelRef.value?.clearValidate();
  addChannelFormData.id = row.id;
  addChannelFormData.name = row.name;
  addChannelFormData.source_account = row.source_account;
  addChannelFormData.source_password = row.source_password;
  addChannelFormData.source_type = row.source_type;
  addChannelFormData.remark = row.remark;
};
const submitAddChannel = async () => {
  try {
    let flag = addChannelFormData.status ? 1 : 2;
    addChannelFormData.status = flag;
    await channelScoreAddApi(addChannelFormData);
    ElMessage({
      type: "success",
      message: `${addChannelFormData.id ? "修改" : "新增"}渠道成功`,
    });
    getChannelList();
    dialogVisible.value = false;
  } catch (error) {}
};
const channelFormRules = reactive<any>({
  name: [{ required: true, message: "请输入渠道名称", trigger: "blur" }],
  source_account: [
    { required: true, message: "请输入资源方账号", trigger: "blur" },
  ],
  source_password: [
    { required: true, message: "请输入资源方密码", trigger: "blur" },
  ],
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
const handleSelectionChange = () => {};
const getChannelList = async () => {
  isLoading.value = true;
  try {
    const res = await getChannelScoreListApi({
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
    lastTime.value = res.data.last_sync_time;
    total.value = res.data.total;
  } catch (error) {}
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
