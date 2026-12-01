<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { ChevronsUpDown } from '@lucide/vue';
import { computed, nextTick, ref } from 'vue';
import LogoutConfirmDialog from '@shared/components/LogoutConfirmDialog.vue';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@shared/components/ui/dropdown-menu';
import {
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@shared/components/ui/sidebar';
import UserInfo from '@shared/components/UserInfo.vue';
import UserMenuContent from '@shared/components/UserMenuContent.vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const { isMobile, state } = useSidebar();
const menuOpen = ref(false);
const logoutDialogOpen = ref(false);

function handleRequestLogout(): void {
    menuOpen.value = false;
    void nextTick(() => {
        logoutDialogOpen.value = true;
    });
}
</script>

<template>
    <SidebarMenu>
        <SidebarMenuItem>
            <DropdownMenu v-model:open="menuOpen">
                <DropdownMenuTrigger as-child>
                    <SidebarMenuButton
                        size="lg"
                        class="data-[state=open]:bg-sidebar-accent data-[state=open]:text-sidebar-accent-foreground"
                        data-test="sidebar-menu-button"
                    >
                        <UserInfo :user="user" />
                        <ChevronsUpDown class="ml-auto size-4" />
                    </SidebarMenuButton>
                </DropdownMenuTrigger>
                <DropdownMenuContent
                    class="w-(--reka-dropdown-menu-trigger-width) min-w-56 rounded-lg"
                    :side="
                        isMobile
                            ? 'bottom'
                            : state === 'collapsed'
                              ? 'left'
                              : 'bottom'
                    "
                    align="end"
                    :side-offset="4"
                >
                    <UserMenuContent
                        :user="user"
                        @request-logout="handleRequestLogout"
                    />
                </DropdownMenuContent>
            </DropdownMenu>
        </SidebarMenuItem>

        <LogoutConfirmDialog
            v-model:open="logoutDialogOpen"
            :user-email="user?.email"
        />
    </SidebarMenu>
</template>
