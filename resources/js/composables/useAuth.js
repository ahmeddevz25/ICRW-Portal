import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

export function useAuth() {
    const page = usePage();
    const user = computed(() => page.props.auth?.user ?? null);
    const isAuthenticated = computed(() => !!user.value);
    const isSuperAdmin = computed(() => !!user.value?.is_super_admin);
    const isAdmin = computed(() => !!user.value?.is_admin);

    function can(permission) {
        if (!user.value) return false;
        if (user.value.is_super_admin) return true;
        const perms = user.value.permissions || [];
        return perms.includes('*') || perms.includes(permission);
    }

    function canAny(permissions = []) {
        return permissions.some((p) => can(p));
    }

    function hasRole(roleSlug) {
        if (!user.value) return false;
        const roles = user.value.roles || [];
        return Array.isArray(roleSlug)
            ? roleSlug.some((r) => roles.includes(r))
            : roles.includes(roleSlug);
    }

    return { user, isAuthenticated, isSuperAdmin, isAdmin, can, canAny, hasRole };
}
