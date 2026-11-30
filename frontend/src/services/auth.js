import { ref } from 'vue';

const TOKEN_KEY = 'pos_token';
const USER_KEY = 'pos_user';

const readUser = () => {
  try {
    const raw = localStorage.getItem(USER_KEY);
    return raw ? JSON.parse(raw) : null;
  } catch {
    localStorage.removeItem(USER_KEY);
    return null;
  }
};

export const token = ref(localStorage.getItem(TOKEN_KEY));
export const user = ref(readUser());

export const setSession = (newToken, newUser) => {
  localStorage.setItem(TOKEN_KEY, newToken);
  localStorage.setItem(USER_KEY, JSON.stringify(newUser));
  token.value = newToken;
  user.value = newUser;
};

export const clearSession = () => {
  localStorage.removeItem(TOKEN_KEY);
  localStorage.removeItem(USER_KEY);
  token.value = null;
  user.value = null;
};
