<template>
    <div>
        <el-card v-permission="16">
            <el-row>
                <el-form v-model="roleFormData">
                    <el-row>
                        <el-form-item label="角色名称">
                            <el-input placeholder="请输入角色名称" v-model="roleFormData.rolename"></el-input>
                        </el-form-item>
                        <el-form-item label="状态">
                            <el-select placeholder="请选择状态" v-model="roleFormData.status">
                                <el-option v-for="item in stateOptions" :key="item.value" :label="item.label"
                                    :value="item.value" />
                            </el-select>
                        </el-form-item>
                    </el-row>
                </el-form>
                <div class="role__btn">
                    <el-button type="primary" :icon="Search" @click="getRoleList">查询</el-button>
                    <el-button type="success" :icon="FolderAdd" @click="showAddOrUpdateRoleDialog({
                        role_id: '',
                        rolename: '',
                        top_id: 0,
                        status: true, remark: '', purview: ''
                    })" v-permission="18">新增角色</el-button>
                </div>
            </el-row>
            <el-table :data="roleList" :row-style="{ height: '80px' }" v-loading="isLoading">
                <el-table-column type="index" label="序号" width="80" align="center" />
                <el-table-column prop="rolename" label="角色名称" />
                <el-table-column property="is_admin" label="角色类型">
                    <template v-slot="{ row }">
                        <div v-if="row.is_admin === 0">前台用户</div>
                        <div v-else-if="row.is_admin === 1">后台管理员</div>
                    </template>
                </el-table-column>
                <el-table-column prop="id" label="角色ID" />
                <el-table-column label="角色状态">
                    <template v-slot="{ row }">
                        <el-tag size="large" v-if="row.status" class="ml-2" type="success">启用</el-tag>
                        <el-tag size="large" v-else class="ml-2" type="danger">禁用</el-tag>
                    </template>
                </el-table-column>
                <el-table-column prop="remark" label="角色描述" />
                <el-table-column prop="create_time" label="创建时间" />
                <el-table-column label="操作">
                    <template v-slot="{ row }">
                        <el-button v-if="!(row.id === 1) && userInfoStore.role_id !== row.id" size="small" text
                            @click='showAddOrUpdateRoleDialog(row)' style="color:#409eff" v-permission="18">修改</el-button>
                        <el-popconfirm title="确定删除该角色吗?" width="200" @confirm="deleteRole(row)">
                            <template #reference>
                                <el-button v-if="!(row.id === 1) && userInfoStore.role_id !== row.id" size="small" text
                                    style="color: #409eff;" v-permission="19">删除</el-button>
                            </template>
                        </el-popconfirm>
                    </template>
                </el-table-column>
            </el-table>
            <el-pagination v-model:current-page="currentPage" v-model:page-size="pageSize" :page-sizes="[10, 20, 50, 100]"
                layout="prev, pager, next, jumper,->,total, sizes" :total="total" @size-change="getRoleList"
                @current-change="getRoleList" />
        </el-card>

        <el-dialog v-model="dialogVisible" :title="`${dialogFormData.role_id ? '修改' : '新建'}角色`" width="40%">
            <el-form label-width="80px" ref="formRef" :model="dialogFormData" :rules="formRules">
                <el-row>
                    <el-form-item label="角色名称" prop="rolename">
                        <el-input v-model="dialogFormData.rolename" placeholder="请输入角色名称"></el-input>
                    </el-form-item>
                </el-row>
                <el-form-item label="角色状态">
                    <el-switch v-model="dialogFormData.status" />
                </el-form-item>
                <el-form-item label="角色描述">
                    <el-input v-model="dialogFormData.remark" type="textarea" placeholder="请输入角色描述" />
                </el-form-item>
                <el-form-item label="角色类型">
                    <el-radio-group v-model="dialogFormData.is_admin" class="ml-4">
                        <el-radio :label="1" size="large">后台管理员(后台角色能看到所有用户信息)</el-radio>
                        <el-radio :label="0" size="large">前台用户</el-radio>
                    </el-radio-group>
                </el-form-item>
                <el-form-item label="菜单权限">
                    <el-row>
                        <el-checkbox v-model="isExpandNode" label="展开/折叠" @change="showAllChild" />
                        <!-- <el-checkbox v-model="isCheckedAll" label="全选/全不选" @change="handleCheckedTreeNodeAll" /> -->
                    </el-row>
                </el-form-item>
                <el-form-item>
                    <el-tree ref="treeRef" :data="allMenus" show-checkbox node-key="id" highlight-current
                        :props="defaultProps" @check="currentChecked" style="width: 200px;" />
                </el-form-item>
            </el-form>
            <template #footer>
                <span class="dialog-footer">
                    <el-button @click="dialogVisible = false">取消</el-button>
                    <el-button type="primary" @click="addOrUpdageRole">
                        {{ `${dialogFormData.role_id ? '修改' : '添加'}` }}
                    </el-button>
                </span>
            </template>
        </el-dialog>
    </div>
</template>

<script lang="ts">
export default {
    name: "XRole"
}
</script>

<script lang="ts" setup>
import { Search, FolderAdd } from '@element-plus/icons-vue'
import { ref, reactive, onMounted, nextTick } from 'vue'
import { getRoleListApi, addOrUpdateRoleApi, getMenuListApi, delRoleApi } from "@/api/acl/role";
import { useUserInfoStore } from '@/stores/userInfo';
import { ElMessage } from 'element-plus'
//新增或修改角色
const dialogVisible = ref(false)
const formRef = ref()
const allMenus = ref([])
const selected = ref([])
const dialogFormData = reactive({
    role_id: "",
    rolename: "",
    status: 0,
    remark: "",
    purview: "",
    is_admin: 0
})
//表单校验规则
const formRules = reactive({
    rolename: [{ required: true, message: "请输入角色名称", trigger: "blur" },],
});
//显示对话框
const showAddOrUpdateRoleDialog = async (row) => {
    formRef.value?.clearValidate()
    dialogFormData.role_id = row.id
    dialogFormData.is_admin = row.is_admin
    dialogFormData.rolename = row.rolename
    dialogFormData.status = row.status
    dialogFormData.remark = row.remark
    getMenuList()
    selected.value = []
    dialogVisible.value = true
}
//新增或修改角色
const addOrUpdageRole = async () => {
    await formRef.value.validate();
    try {
        let flag = dialogFormData.status ? 1 : 2
        dialogFormData.status = flag
        await addOrUpdateRoleApi(dialogFormData)
        dialogFormData.purview = ""
        ElMessage({
            type: "success",
            message: `${dialogFormData.role_id ? '修改' : '新增'}角色成功`
        })
        getRoleList()
        dialogVisible.value = false
    } catch (error) { }
}
//树形控件
const isExpandNode = ref(false)
const isCheckedAll = ref(false)
const userInfoStore = useUserInfoStore()
const emit = defineEmits(["check-change"])
const getMenuList = async () => {
    let ids = dialogFormData.role_id ? dialogFormData.role_id : userInfoStore.role_id
    try {
        const res = await getMenuListApi(ids)
        allMenus.value = res.data.allMenus
        if (!dialogFormData.role_id) return
        selected.value = res.data.selected
        selected.value.forEach(item => {
            nextTick(() => {
                let node = treeRef.value.getNode(item)
                if (node?.isLeaf) {
                    treeRef.value.setChecked(node, true)
                }
            })
        })
        dialogFormData.purview = res.data.selected.join()
    } catch (error) {
    }
}
//展开、折叠
const showAllChild = () => {
    const value = isExpandNode.value
    for (let i = 0; i < allMenus.value.length; i++) {
        treeRef.value.store.nodesMap[allMenus.value[i].id].expanded = value;
    }
}
//全选、全不选
const handleCheckedTreeNodeAll = () => {
    treeRef.value.setCheckedNodes(isCheckedAll.value ? allMenus.value : [])
    nextTick(() => {
        allMenus.value.forEach(node => {
            treeRef.value.setChecked(node, isCheckedAll.value)
            emit('check-change', node, isCheckedAll.value)
        })
    })
}
//选中菜单权限
const currentChecked = (nodeObj, SelectedObj) => {
    dialogFormData.purview = [...SelectedObj.checkedKeys, ...SelectedObj.halfCheckedKeys].join()
}

const treeRef = ref()

const defaultProps = {
    children: 'children',
    label: 'name',
    disabled: 'disabled',
}

//重置表单
const reset = () => {
    selected.value = []
    isCheckedAll.value = false
    isExpandNode.value = false
    dialogVisible.value = false
}
//查询角色列表
const currentPage = ref(1)
const pageSize = ref(10)
const roleList = ref([])
const total = ref(0)
const roleFormData = reactive({
    rolename: "",
    status: 0
})
const isLoading = ref(false)
//获取角色权限
const getRoleList = async () => {
    isLoading.value = true
    try {
        const data = { ...roleFormData, page: currentPage.value, size: pageSize.value }
        const res = await getRoleListApi(data)
        roleList.value = res.data.data.map(item => {
            if (item.status === 1) {
                item.status = true
            } else {
                item.status = false
            }
            return item
        });
        total.value = res.data.total
    } catch (error) { }
    isLoading.value = false
}
onMounted(getRoleList)

//删除角色按钮
const deleteRole = async (row) => {
    await delRoleApi(row.id)
    ElMessage({
        type: "success",
        message: "删除角色成功"
    })
    getRoleList()
}
//下拉菜单选项
const stateOptions = [
    {
        value: 0,
        label: '全部',
    },
    {
        value: 1,
        label: '启用',
    },
    {
        value: 2,
        label: '禁用',
    },
]
</script>

<style scoped>
.el-table {
    margin: 20px 0;
}

.el-form-item {
    margin-left: 20px;
}

.role__btn {
    margin-left: 20px;
}

.cell .el-button+.el-button {
    margin-left: 0;
}

.el-tree {
    padding: 10px;
    border-radius: 2px;
    box-shadow: 0 0 0 1px #dcdfe6
}
</style>