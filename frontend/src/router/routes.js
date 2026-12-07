// meta.titleKey: i18n key of the page title (App.vue sets document.title)
export default [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/auth/LoginView.vue'),
    props: (route) => ({ redirect: typeof route.query.redirect === 'string' ? route.query.redirect : null }),
    meta: { guestOnly: true, titleKey: 'pages.login', layout: 'auth' },
  },
  {
    path: '/register',
    name: 'register',
    component: () => import('@/views/auth/RegisterView.vue'),
    meta: { guestOnly: true, titleKey: 'pages.register', layout: 'auth' },
  },
  {
    path: '/',
    name: 'dashboard',
    component: () => import('@/views/DashboardView.vue'),
    meta: { requiresAuth: true, titleKey: 'nav.dashboard' },
  },
  {
    path: '/diary',
    meta: { requiresAuth: true },
    children: [
      { path: '', name: 'diary', component: () => import('@/views/diary/DiaryListView.vue'), meta: { titleKey: 'nav.diary' } },
      { path: 'new', name: 'diary-create', component: () => import('@/views/diary/DiaryFormView.vue'), meta: { titleKey: 'pages.newEntry' } },
      {
        path: ':id/edit',
        name: 'diary-edit',
        component: () => import('@/views/diary/DiaryFormView.vue'),
        props: true,
        meta: { titleKey: 'pages.editEntry' },
      },
    ],
  },
  {
    path: '/learnings',
    meta: { requiresAuth: true },
    children: [
      { path: '', name: 'learnings', component: () => import('@/views/learnings/LearningListView.vue'), meta: { titleKey: 'nav.learnings' } },
      { path: 'new', name: 'learning-create', component: () => import('@/views/learnings/LearningFormView.vue'), meta: { titleKey: 'pages.newLearning' } },
      {
        path: ':id/edit',
        name: 'learning-edit',
        component: () => import('@/views/learnings/LearningFormView.vue'),
        props: true,
        meta: { titleKey: 'pages.editLearning' },
      },
    ],
  },
  {
    path: '/summary',
    name: 'summary',
    component: () => import('@/views/summary/SummaryView.vue'),
    meta: { requiresAuth: true, titleKey: 'nav.summary' },
  },
  {
    path: '/tasks',
    name: 'tasks',
    component: () => import('@/views/tasks/TaskListView.vue'),
    meta: { requiresAuth: true, titleKey: 'nav.tasks' },
  },
  {
    path: '/tags',
    name: 'tags',
    component: () => import('@/views/tags/TagListView.vue'),
    props: (route) => ({ initialType: route.query.type === 'learning' ? 'learning' : 'diary' }),
    meta: { requiresAuth: true, titleKey: 'nav.tags' },
  },
  {
    path: '/goals',
    name: 'goals',
    component: () => import('@/views/goals/GoalListView.vue'),
    meta: { requiresAuth: true, titleKey: 'nav.goals' },
  },
  {
    path: '/expenses',
    name: 'expenses',
    component: () => import('@/views/expenses/ExpenseListView.vue'),
    meta: { requiresAuth: true, titleKey: 'nav.expenses' },
  },
  {
    path: '/bills',
    name: 'bills',
    component: () => import('@/views/bills/BillListView.vue'),
    props: (route) => ({ openNew: route.query.new === '1' }),
    meta: { requiresAuth: true, requiresBillAccess: true, titleKey: 'nav.bills' },
  },
  {
    path: '/bills/pending',
    name: 'bills-pending',
    component: () => import('@/views/bills/BillsPendingView.vue'),
    meta: { requiresAuth: true, titleKey: 'nav.bills' },
  },
  {
    path: '/admin/users',
    name: 'admin-users',
    component: () => import('@/views/admin/AdminUserListView.vue'),
    meta: { requiresAuth: true, requiresAdmin: true, titleKey: 'nav.users' },
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/views/NotFoundView.vue'),
    meta: { titleKey: 'pages.notFound', layout: 'auth' },
  },
]
