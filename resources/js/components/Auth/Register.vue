<template>
  <div class="auth-container">
    <div class="auth-card">
      <div class="auth-top-nav">
        <router-link to="/" class="back-link">
          <Icon name="PhArrowLeft" weight="bold" size="16" />
          <span>Accueil</span>
        </router-link>
      </div>

      <div class="auth-brand">
        <Icon name="PhFeather" weight="duotone" size="34" />
        <h1>Créer mon compte</h1>
        <p class="auth-subtitle">Ouvrez votre carnet de lecture personnel en quelques secondes.</p>
      </div>

      <form @submit.prevent="handleRegister" novalidate>
        <div class="form-group">
          <label for="register-name">Nom ou pseudo</label>
          <input
            id="register-name"
            type="text"
            v-model="form.name"
            required
            autocomplete="name"
            placeholder="Camille Dupont"
          />
        </div>

        <div class="form-group">
          <label for="register-email">Adresse email</label>
          <input
            id="register-email"
            type="email"
            v-model="form.email"
            required
            autocomplete="email"
            placeholder="vous@exemple.fr"
          />
        </div>

        <div class="form-group">
          <label for="register-password">Mot de passe</label>
          <div class="password-wrapper">
            <input
              id="register-password"
              :type="showPassword ? 'text' : 'password'"
              v-model="form.password"
              required
              autocomplete="new-password"
              placeholder="8 caractères minimum"
            />
            <button
              type="button"
              class="toggle-password-btn"
              :aria-label="showPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe'"
              @click="showPassword = !showPassword"
            >
              <Icon :name="showPassword ? 'PhEyeSlash' : 'PhEye'" weight="regular" size="20" />
            </button>
          </div>
        </div>

        <div class="form-group">
          <label for="register-password-confirm">Confirmer le mot de passe</label>
          <div class="password-wrapper">
            <input
              id="register-password-confirm"
              :type="showConfirm ? 'text' : 'password'"
              v-model="form.password_confirmation"
              required
              autocomplete="new-password"
              placeholder="Répétez votre mot de passe"
            />
            <button
              type="button"
              class="toggle-password-btn"
              :aria-label="showConfirm ? 'Masquer la confirmation' : 'Afficher la confirmation'"
              @click="showConfirm = !showConfirm"
            >
              <Icon :name="showConfirm ? 'PhEyeSlash' : 'PhEye'" weight="regular" size="20" />
            </button>
          </div>
        </div>

        <div v-if="errorMessage" class="error-msg" role="alert">
          <Icon name="PhWarningCircle" weight="fill" size="18" />
          <span>{{ errorMessage }}</span>
        </div>

        <button type="submit" class="submit-btn" :disabled="isLoading">
          <Icon name="PhUserPlus" weight="bold" size="18" />
          <span>{{ isLoading ? 'Création en cours...' : "S'inscrire" }}</span>
        </button>
      </form>

      <div class="auth-links">
        <span>Déjà un compte ?</span>
        <router-link to="/login">Se connecter</router-link>
      </div>

      <div class="auth-legal">
        En créant un compte, vous acceptez nos
        <router-link to="/legal">CGU & Politique de confidentialité</router-link>.
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import axios from 'axios';
import Icon from '../Shared/Icon.vue';
import { useTheme } from '../../composables/useTheme';

const router = useRouter();
const { fetchTheme } = useTheme();
const form = ref({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
});
const showPassword = ref(false);
const showConfirm = ref(false);
const isLoading = ref(false);
const errorMessage = ref('');

const handleRegister = async () => {
  isLoading.value = true;
  errorMessage.value = '';

  try {
    await axios.get('/sanctum/csrf-cookie');
    const response = await axios.post('/api/register', form.value);

    if (response.data.access_token) {
      const token = response.data.access_token;
      localStorage.setItem('auth_token', token);
      window.axios.defaults.headers.common['Authorization'] = `Bearer ${token}`;
      await fetchTheme();
      router.push('/dashboard');
    }
  } catch (error) {
    if (error.response && error.response.status === 422) {
      const errors = error.response.data.errors;
      errorMessage.value = Object.values(errors).flat().join(' ');
    } else {
      errorMessage.value = "Une erreur est survenue lors de l'inscription.";
    }
  } finally {
    isLoading.value = false;
  }
};
</script>

<style scoped>
.auth-container {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: calc(100vh - 3rem);
  padding: 0.5rem;
}

.auth-card {
  background: var(--color-surface, rgba(255, 252, 245, 0.92));
  backdrop-filter: blur(12px);
  padding: 2rem 2.5rem;
  border: 1px solid var(--color-border, rgba(44, 30, 22, 0.18));
  border-radius: 16px;
  width: 100%;
  max-width: 450px;
  box-shadow: var(--shadow-card, 0 12px 32px rgba(44, 30, 22, 0.12));
}

.auth-top-nav {
  margin-bottom: 0.5rem;
}

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 0.4rem;
  font-size: 0.95rem;
  color: var(--color-text-muted, #6e563a);
  transition: color 0.15s ease;
}

.back-link:hover {
  color: var(--color-primary, #721c24);
}

.auth-brand {
  text-align: center;
  margin-bottom: 1.4rem;
  color: var(--color-primary, #721c24);
}

.auth-brand h1 {
  margin: 0.25rem 0 0.2rem 0;
  font-size: 1.9rem;
  color: var(--color-primary, #721c24);
}

.auth-subtitle {
  margin: 0;
  font-size: 0.96rem;
  color: var(--color-text-muted, #6e563a);
}

.form-group {
  margin-bottom: 1rem;
}

label {
  display: block;
  margin-bottom: 0.35rem;
  font-size: 0.95rem;
  font-weight: 600;
  color: var(--color-text, #2c1e16);
}

input {
  background: var(--color-bg, #faf6ee);
  border: 1.5px solid var(--color-border, rgba(44, 30, 22, 0.22));
  border-radius: 10px;
  color: var(--color-text, #2c1e16);
  font-size: 1rem;
  padding: 0.62rem 0.9rem;
  width: 100%;
  box-sizing: border-box;
  transition: border-color 0.2s ease, box-shadow 0.2s ease;
}

input:focus {
  outline: none;
  border-color: var(--color-primary, #721c24);
  box-shadow: 0 0 0 3px var(--color-primary-light, rgba(114, 28, 36, 0.12));
}

.password-wrapper {
  position: relative;
}

.password-wrapper input {
  padding-right: 2.75rem;
}

.toggle-password-btn {
  position: absolute;
  right: 0.5rem;
  top: 50%;
  transform: translateY(-50%);
  background: transparent;
  border: none;
  color: var(--color-text-muted, #6e563a);
  padding: 0.35rem;
  border-radius: 6px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.toggle-password-btn:hover {
  color: var(--color-primary, #721c24);
}

.submit-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  font-size: 1.08rem;
  font-weight: 600;
  padding: 0.76rem 1.5rem;
  width: 100%;
  margin-top: 0.5rem;
  background-color: var(--color-primary, #721c24);
  color: #ffffff;
  border: none;
  border-radius: 10px;
  transition: background-color 0.2s ease, transform 0.15s ease;
}

.submit-btn:hover:not(:disabled) {
  background-color: var(--color-primary-hover, #5a151c);
  transform: translateY(-1px);
}

.submit-btn:disabled {
  opacity: 0.55;
  cursor: not-allowed;
}

.error-msg {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  color: #b91c1c;
  background: rgba(220, 38, 38, 0.08);
  border: 1px solid rgba(220, 38, 38, 0.25);
  border-radius: 8px;
  padding: 0.6rem 0.85rem;
  margin-bottom: 0.9rem;
  font-size: 0.94rem;
  font-weight: 600;
}

.auth-links {
  display: flex;
  justify-content: center;
  gap: 0.45rem;
  margin-top: 1.25rem;
  font-size: 0.98rem;
  color: var(--color-text-muted, #6e563a);
  flex-wrap: wrap;
}

.auth-links a {
  color: var(--color-primary, #721c24);
  font-weight: 700;
}

.auth-links a:hover {
  text-decoration: underline;
}

.auth-legal {
  margin-top: 0.85rem;
  text-align: center;
  font-size: 0.85rem;
  color: var(--color-text-muted, #6e563a);
}

.auth-legal a {
  color: var(--color-primary, #721c24);
  text-decoration: underline;
}

@media (max-width: 480px) {
  .auth-card {
    padding: 1.5rem 1.25rem;
  }
}
</style>
