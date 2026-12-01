import { createRouter, createWebHistory } from 'vue-router';
import LoginView from '../views/LoginView.vue';
import DashboardView from '../views/DashboardView.vue';
import CategoriesView from '../views/CategoriesView.vue';
import ProductsView from '../views/ProductsView.vue';
import StockView from '../views/StockView.vue';
import StockLogsView from '../views/StockLogsView.vue';
import PosView from '../views/PosView.vue';
import HistoryView from '../views/HistoryView.vue';
import ReportsView from '../views/ReportsView.vue';
import { token, user } from '../services/auth';

const adminHome = '/dashboard';
const kasirHome = '/pos';

const routes = [
  { path: '/', redirect: '/login' },
  { path: '/login', name: 'login', component: LoginView },
  {
    path: '/dashboard',
    name: 'dashboard',
    component: DashboardView,
    meta: { requiresAuth: true, role: 'admin' },
  },
  {
    path: '/categories',
    name: 'categories',
    component: CategoriesView,
    meta: { requiresAuth: true, role: 'admin' },
  },
  {
    path: '/products',
    name: 'products',
    component: ProductsView,
    meta: { requiresAuth: true, role: 'admin' },
  },
  {
    path: '/stock',
    name: 'stock',
    component: StockView,
    meta: { requiresAuth: true, role: 'admin' },
  },
  {
    path: '/stock-logs',
    name: 'stock-logs',
    component: StockLogsView,
    meta: { requiresAuth: true, role: 'admin' },
  },
  {
    path: '/pos',
    name: 'pos',
    component: PosView,
    meta: { requiresAuth: true, role: 'kasir' },
  },
  {
    path: '/history',
    name: 'history',
    component: HistoryView,
    meta: { requiresAuth: true, role: 'kasir' },
  },
  {
    path: '/reports',
    name: 'reports',
    component: ReportsView,
    meta: { requiresAuth: true, role: 'admin' },
  },
  { path: '/:pathMatch(.*)*', redirect: '/' },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
});

router.beforeEach((to, from, next) => {
  const currentToken = token.value;
  const currentUser = user.value;
  const homeFor = (role) => (role === 'admin' ? adminHome : kasirHome);

  if (to.meta.requiresAuth && !currentToken) {
    return next('/login');
  }

  if (to.path === '/login' && currentToken && currentUser) {
    return next(homeFor(currentUser.role));
  }

  if (to.meta.role && currentUser?.role !== to.meta.role) {
    return next(homeFor(currentUser?.role));
  }

  next();
});

export default router;
