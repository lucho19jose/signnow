<template>
  <q-card style="width: 400px; max-width: 90vw">
    <q-card-section class="bg-primary text-white text-center">
      <div class="text-h4 text-weight-bold">SignNow</div>
      <div class="text-subtitle2">Electronic Signature Platform</div>
    </q-card-section>

    <q-card-section>
      <q-form @submit="onSubmit" class="q-gutter-md">
        <q-input
          v-model="email"
          label="Email"
          type="email"
          outlined
          :rules="[val => !!val || 'Email is required']"
        >
          <template v-slot:prepend>
            <q-icon name="email" />
          </template>
        </q-input>

        <q-input
          v-model="password"
          label="Password"
          :type="isPwd ? 'password' : 'text'"
          outlined
          :rules="[val => !!val || 'Password is required']"
        >
          <template v-slot:prepend>
            <q-icon name="lock" />
          </template>
          <template v-slot:append>
            <q-icon
              :name="isPwd ? 'visibility_off' : 'visibility'"
              class="cursor-pointer"
              @click="isPwd = !isPwd"
            />
          </template>
        </q-input>

        <div class="row justify-between items-center">
          <q-checkbox v-model="remember" label="Remember me" />
          <router-link
            to="/auth/forgot-password"
            class="text-primary"
            style="text-decoration: none"
          >
            Forgot password?
          </router-link>
        </div>

        <q-btn
          type="submit"
          label="Login"
          color="primary"
          class="full-width"
          size="lg"
          :loading="loading"
        />

        <div class="text-center">
          Don't have an account?
          <router-link to="/auth/register" class="text-primary">
            Sign up
          </router-link>
        </div>
      </q-form>
    </q-card-section>

    <q-card-section class="q-pt-none">
      <q-separator class="q-mb-md" />
      <div class="text-center text-grey-7 q-mb-md">Or continue with</div>

      <div class="row q-gutter-sm">
        <q-btn
          outline
          color="primary"
          class="col"
          icon="fab fa-google"
          label="Google"
        />
        <q-btn
          outline
          color="primary"
          class="col"
          icon="fab fa-microsoft"
          label="Microsoft"
        />
      </div>
    </q-card-section>
  </q-card>
</template>

<script>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { Notify } from 'quasar';

export default {
  name: 'LoginPage',

  setup() {
    const router = useRouter();
    const email = ref('');
    const password = ref('');
    const remember = ref(false);
    const isPwd = ref(true);
    const loading = ref(false);

    const onSubmit = async () => {
      loading.value = true;

      try {
        // TODO: Implement actual API call
        await new Promise(resolve => setTimeout(resolve, 1000));

        // Simulate successful login
        localStorage.setItem('token', 'demo-token');

        Notify.create({
          type: 'positive',
          message: 'Login successful!'
        });

        router.push('/dashboard');
      } catch (error) {
        Notify.create({
          type: 'negative',
          message: 'Login failed. Please try again.'
        });
      } finally {
        loading.value = false;
      }
    };

    return {
      email,
      password,
      remember,
      isPwd,
      loading,
      onSubmit
    };
  }
};
</script>
