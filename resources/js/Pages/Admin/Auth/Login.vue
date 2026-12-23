<script setup>
import { ref, onMounted } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useFormat } from '@/composables/useFormat';
import { useToast } from '@/composables/useToast';

const page = usePage();
const { assetUrl, appLink } = useFormat();
const toast = useToast();

const showPassword = ref(false);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

function submit() {
    form.post(appLink('/admin/login'), {
        onFinish: () => form.reset('password'),
    });
}

onMounted(() => {
    const flash = page.props.flash || {};
    if (flash.error) toast.error(flash.error);
    if (flash.warning) toast.warning(flash.warning);
    if (flash.success) toast.success(flash.success);
});
</script>

<template>
    <Head title="Executive Portal Login" />

    <div class="icrw-login-page">
        <div class="icrw-login-card shadow-lg">
            <div class="text-center mb-4">
                <div class="icrw-login-seal mx-auto mb-3">
                    <img :src="assetUrl('index/welcome/logo.png')" alt="ICRW Seal" />
                </div>
                <span class="badge rounded-pill px-3 py-1 mb-2" style="background: rgba(197, 168, 105, 0.16); color: #9a7c38; font-weight: 700; font-size: 11px; letter-spacing: 0.8px;">
                    ADMIN PORTAL
                </span>
                <h4 class="fw-bold mb-1" style="color: #092145;">ICRW Admin Portal</h4>
                <p class="text-muted small mb-0">Sign in with your administrative credentials</p>
            </div>

            <div v-if="page.props.flash?.error" class="alert alert-danger py-2 px-3 small mb-3">
                <i class="bx bx-error-circle me-1"></i>{{ page.props.flash.error }}
            </div>
            <div v-if="page.props.flash?.warning" class="alert alert-warning py-2 px-3 small mb-3">
                <i class="bx bx-time-five me-1"></i>{{ page.props.flash.warning }}
            </div>

            <form @submit.prevent="submit">
                <div class="mb-3">
                    <label for="adminEmail" class="form-label small fw-bold text-dark">Administrative Email</label>
                    <input
                        id="adminEmail"
                        v-model="form.email"
                        type="email"
                        class="form-control"
                        :class="{ 'is-invalid': form.errors.email }"
                        placeholder="admin@icrw.net"
                        required
                        autofocus
                    />
                    <div v-if="form.errors.email" class="invalid-feedback">{{ form.errors.email }}</div>
                </div>

                <div class="mb-3">
                    <label for="adminPassword" class="form-label small fw-bold text-dark">Password</label>
                    <div class="input-group">
                        <input
                            id="adminPassword"
                            v-model="form.password"
                            :type="showPassword ? 'text' : 'password'"
                            class="form-control"
                            :class="{ 'is-invalid': form.errors.password }"
                            placeholder="••••••••"
                            required
                        />
                        <button type="button" class="btn btn-outline-secondary" @click="showPassword = !showPassword">
                            <i class="bx" :class="showPassword ? 'bx-hide' : 'bx-show'"></i>
                        </button>
                    </div>
                    <div v-if="form.errors.password" class="text-danger small mt-1">{{ form.errors.password }}</div>
                </div>

                <div class="form-check mb-4">
                    <input id="adminRemember" v-model="form.remember" type="checkbox" class="form-check-input" />
                    <label for="adminRemember" class="form-check-label small text-muted">Keep me signed in on this device</label>
                </div>

                <button type="submit" class="btn btn-primary w-100 py-2 fw-bold" :disabled="form.processing">
                    <span v-if="form.processing" class="spinner-border spinner-border-sm me-2"></span>
                    {{ form.processing ? 'Signing In...' : 'Sign In' }}
                </button>
            </form>

            <div class="text-center mt-4 pt-3 border-top">
                <a :href="appLink('/')" class="small text-muted text-decoration-none">
                    <i class="bx bx-arrow-back me-1"></i> Return to Public Website
                </a>
            </div>
        </div>
    </div>
</template>

<style scoped>
.icrw-login-page {
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px 16px;
    background: linear-gradient(135deg, #06162e 0%, #092145 55%, #153452 100%);
}
.icrw-login-card {
    width: 100%;
    max-width: 430px;
    background: #ffffff;
    border-radius: 18px;
    padding: 36px 32px;
    border: 1px solid rgba(197, 168, 105, 0.25);
}
.icrw-login-seal {
    width: 72px;
    height: 72px;
    border-radius: 50%;
    background: #ffffff;
    border: 2px solid #c5a869;
    padding: 4px;
    box-shadow: 0 6px 18px rgba(9, 33, 69, 0.14);
}
.icrw-login-seal img {
    width: 100%;
    height: 100%;
    object-fit: contain;
    border-radius: 50%;
}
</style>
